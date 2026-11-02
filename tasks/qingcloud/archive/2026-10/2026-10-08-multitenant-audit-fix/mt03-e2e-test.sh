#!/bin/bash
# MT-03 E2E 越权用例实测（本地 docker，host 8000→nginx:80）
# 前置：库可写（种测试卡密）；结束后脚本自清理测试数据。
BASE="http://localhost:8000"
JAR_A=/tmp/mt03_a.jar
JAR_B=/tmp/mt03_b.jar
JAR_N=/tmp/mt03_n.jar   # 未登录但持有 CSRF 会话（JSON 端点未登录用例）
PHONE_A=19900000081
PHONE_B=19900000082
PASS=0; FAIL=0

db() { # $1=SQL（root 密码取容器环境变量，库=dev5_qingruyun）
  docker exec qingframe-mysql sh -c 'exec mysql -uroot -p"$MYSQL_ROOT_PASSWORD" dev5_qingruyun -N -e "$1"' db "$1" 2>/dev/null
}
TEST_CODES=()

check() { # $1=用例名 $2=期望(has/not) $3=关键词 $4=body
  local name="$1" mode="$2" kw="$3" body="$4"
  if [ "$mode" = "has" ]; then
    if echo "$body" | grep -q "$kw"; then PASS=$((PASS+1)); echo "PASS  $name"; else FAIL=$((FAIL+1)); echo "FAIL  $name  (未找到: $kw)"; printf '%s' "$body" | head -c 400 > /tmp/mt03_lastfail.txt; fi
  else
    if echo "$body" | grep -q "$kw"; then FAIL=$((FAIL+1)); echo "FAIL  $name  (不应出现: $kw)"; printf '%s' "$body" | head -c 400 > /tmp/mt03_lastfail.txt; else PASS=$((PASS+1)); echo "PASS  $name"; fi
  fi
}

checkj() { # JSON 响应中文断言（message() 输出 \uXXXX 转义，grep -F 固定串匹配）
  local name="$1" kw="$2" body="$3"
  if printf '%s' "$body" | grep -qF "$kw"; then PASS=$((PASS+1)); echo "PASS  $name"; else FAIL=$((FAIL+1)); echo "FAIL  $name  (未找到: $kw)"; printf '%s' "$body" | head -c 400 > /tmp/mt03_lastfail.txt; fi
}

code_() { # $1=用例名 $2=期望code $3=实际code
  if [ "$2" = "$3" ]; then PASS=$((PASS+1)); echo "PASS  $1"; else FAIL=$((FAIL+1)); echo "FAIL  $1  (期望 $2 实际 $3)"; fi
}

csrf_of() { # $1=jar → 页面内 CSRF token
  curl -s -b "$1" -c "$1" "$BASE/app/m/qingcloud/auth/login?i=1" | grep -oE "X-CSRF-TOKEN': '[A-Za-z0-9]+'" | head -1 | sed "s/.*'\(.*\)'/\1/"
}

post() { # $1=jar $2=url $3=data
  local jar="$1" url="$2" data="$3"
  local token=$(csrf_of "$jar")
  curl -s -b "$jar" -c "$jar" -X POST "$url" -H "X-CSRF-TOKEN: $token" -H "X-Requested-With: XMLHttpRequest" --data "$data"
}

echo "=== 0. 测试前置：种测试卡密 ==="
db "INSERT INTO ims_cloud_code (batch_no, code, type, face_value, status, created_at, updated_at) VALUES ('MT03','MT03-TEST-0001','goods',9.90,'unused',NOW(),NOW());"
TEST_CODES+=("MT03-TEST-0001")
echo "      卡密 MT03-TEST-0001 已种入"

echo "=== 1. 未登录拦截（12 个页面端点）==="
for ep in "site/index" "site/create" "site/authorize" "code/index" "code/records" "workOrder/index" "workOrder/create" "workOrder/detail?id=1" "developer/index" "developer/apps" "developer/income" "auth/center"; do
  case "$ep" in *\?*) url="$BASE/app/m/qingcloud/$ep&i=1";; *) url="$BASE/app/m/qingcloud/$ep?i=1";; esac
  body=$(curl -s "$url")
  check "未登录 $ep → 请先登录" has "请先登录" "$body"
done

echo "=== 1b. 未登录 JSON 端点（持 CSRF 会话无登录态）==="
rm -f "$JAR_N"
body=$(post "$JAR_N" "$BASE/app/m/qingcloud/site/save?i=1" 'name=intrude&urls=%5B%22https%3A%2F%2Fx.com%22%5D')
checkj "未登录 site/save → 请先登录" '\u8bf7\u5148\u767b\u5f55' "$body"
body=$(post "$JAR_N" "$BASE/app/m/qingcloud/code/activate?i=1" "code=MT03-TEST-0001")
checkj "未登录 code/activate → 请先登录" '\u8bf7\u5148\u767b\u5f55' "$body"
body=$(post "$JAR_N" "$BASE/app/m/qingcloud/workOrder/submit?i=1" "title=x&content=y")
checkj "未登录 workOrder/submit → 请先登录" '\u8bf7\u5148\u767b\u5f55' "$body"
body=$(post "$JAR_N" "$BASE/app/m/qingcloud/workOrder/reply?i=1" "order_id=1&content=x")
checkj "未登录 workOrder/reply → 请先登录" '\u8bf7\u5148\u767b\u5f55' "$body"
body=$(post "$JAR_N" "$BASE/app/m/qingcloud/developer/apply?i=1" "real_name=intruder")
checkj "未登录 developer/apply → 请先登录" '\u8bf7\u5148\u767b\u5f55' "$body"

echo "=== 2. 用户A 注册（会话写入）==="
rm -f "$JAR_A" "$JAR_B"
body=$(post "$JAR_A" "$BASE/app/m/qingcloud/auth/doRegister?i=1" "phone=$PHONE_A&password=test123456&nickname=MT03UserA")
check "A 注册成功" has '"type":"success"' "$body"
A_UID=$(echo "$body" | grep -oE '"user_id":[0-9]+' | head -1 | sed 's/.*://')
echo "      A_UID=$A_UID"

echo "=== 3. A 会话页面渲染（?-> 修复页 200）==="
for ep in "site/index" "site/create" "site/authorize" "code/index" "code/records" "workOrder/index" "workOrder/create" "developer/index" "developer/apps" "developer/income" "auth/center"; do
  c=$(curl -s -o /dev/null -w "%{http_code}" -b "$JAR_A" "$BASE/app/m/qingcloud/$ep?i=1")
  code_ "A $ep 渲染 200" "200" "$c"
done

echo "=== 4. A 业务流：新增站点 ==="
body=$(post "$JAR_A" "$BASE/app/m/qingcloud/site/save?i=1" 'name=MT03%E7%AB%99%E7%82%B9&urls=%5B%22https%3A%2F%2Fmt03.example.com%22%5D')
check "site/save 成功" has '"type":"success"' "$body"
body=$(curl -s -b "$JAR_A" "$BASE/app/m/qingcloud/site/index?i=1")
check "site/index 显示自己的站点" has "MT03站点" "$body"

echo "=== 5. A 业务流：激活卡密 ==="
body=$(post "$JAR_A" "$BASE/app/m/qingcloud/code/activate?i=1" "code=MT03-TEST-0001")
check "code/activate 成功" has '"type":"success"' "$body"
body=$(curl -s -b "$JAR_A" "$BASE/app/m/qingcloud/code/records?i=1")
check "code/records 显示激活记录（归属 A）" has "MT03-TEST-0001" "$body"
UID_IN_DB=$(db "SELECT user_id FROM ims_cloud_code WHERE code='MT03-TEST-0001';")
code_ "卡密落库归属=会话用户（期望 $A_UID）" "$A_UID" "$UID_IN_DB"

echo "=== 6. A 业务流：工单 ==="
body=$(post "$JAR_A" "$BASE/app/m/qingcloud/workOrder/submit?i=1" 'title=MT03%E5%B7%A5%E5%8D%95&content=%E6%B5%8B%E8%AF%95%E5%86%85%E5%AE%B9&category_id=0')
check "workOrder/submit 成功" has '"type":"success"' "$body"
WO_ID=$(echo "$body" | grep -oE '"order_id":[0-9]+' | head -1 | sed 's/.*://')
echo "      WO_ID=$WO_ID"
body=$(curl -s -b "$JAR_A" "$BASE/app/m/qingcloud/workOrder/index?i=1")
check "workOrder/index 显示自己的工单" has "MT03工单" "$body"
body=$(curl -s -b "$JAR_A" "$BASE/app/m/qingcloud/workOrder/detail?i=1&id=$WO_ID")
check "workOrder/detail 渲染" has "工单详情" "$body"
check "detail 显示提交内容" has "测试内容" "$body"
body=$(post "$JAR_A" "$BASE/app/m/qingcloud/workOrder/reply?i=1" "order_id=$WO_ID&content=MT03%E8%BF%BD%E5%8A%A0%E5%8F%8D%E9%A6%88%E5%86%85%E5%AE%B9")
check "workOrder/reply 成功" has '"type":"success"' "$body"
body=$(curl -s -b "$JAR_A" "$BASE/app/m/qingcloud/workOrder/detail?i=1&id=$WO_ID")
check "detail 显示追加反馈" has "MT03追加反馈内容" "$body"

echo "=== 7. A 业务流：开发者认证 ==="
body=$(post "$JAR_A" "$BASE/app/m/qingcloud/developer/apply?i=1" 'real_name=MT03%E5%BC%80%E5%8F%91%E8%80%85&developer_type=personal')
check "developer/apply 成功" has '"type":"success"' "$body"
DEV_CNT=$(db "SELECT COUNT(*) FROM ims_cloud_developer WHERE user_id=$A_UID;")
code_ "开发者档案落库归属=会话用户（期望 1）" "1" "$DEV_CNT"
body=$(curl -s -b "$JAR_A" "$BASE/app/m/qingcloud/developer/index?i=1")
check "developer/index 显示认证信息" has "MT03开发者" "$body"

echo "=== 8. A 个人中心（会话身份）==="
body=$(curl -s -b "$JAR_A" "$BASE/app/m/qingcloud/auth/center?i=1")
check "center 显示 A 昵称" has "MT03UserA" "$body"
body=$(curl -s -b "$JAR_A" "$BASE/app/m/qingcloud/auth/center?i=1&user_id=99999")
check "center 带 user_id=99999 仍显示 A（参数忽略）" has "MT03UserA" "$body"

echo "=== 9. 用户B 注册并越权访问 A 数据 ==="
body=$(post "$JAR_B" "$BASE/app/m/qingcloud/auth/doRegister?i=1" "phone=$PHONE_B&password=test123456&nickname=MT03UserB")
check "B 注册成功" has '"type":"success"' "$body"
B_UID=$(echo "$body" | grep -oE '"user_id":[0-9]+' | head -1 | sed 's/.*://')
echo "      B_UID=$B_UID"

body=$(curl -s -b "$JAR_B" "$BASE/app/m/qingcloud/workOrder/detail?i=1&id=$WO_ID")
check "B 查看 A 工单 → 工单不存在" has "工单不存在" "$body"
body=$(curl -s -b "$JAR_B" "$BASE/app/m/qingcloud/workOrder/detail?i=1&id=$WO_ID&user_id=$A_UID")
check "B 查看 A 工单（伪造 user_id）→ 工单不存在" has "工单不存在" "$body"
body=$(post "$JAR_B" "$BASE/app/m/qingcloud/workOrder/reply?i=1" "order_id=$WO_ID&content=B-intrude")
checkj "B 回复 A 工单 → 工单不存在" '\u5de5\u5355\u4e0d\u5b58\u5728' "$body"
body=$(post "$JAR_B" "$BASE/app/m/qingcloud/workOrder/reply?i=1" "order_id=$WO_ID&user_id=$A_UID&content=B-intrude")
checkj "B 回复 A 工单（伪造 user_id）→ 工单不存在" '\u5de5\u5355\u4e0d\u5b58\u5728' "$body"

body=$(curl -s -b "$JAR_B" "$BASE/app/m/qingcloud/site/index?i=1&user_id=$A_UID")
check "B 站点列表（伪造 user_id=A）不出现 A 站点" not "MT03站点" "$body"
body=$(curl -s -b "$JAR_B" "$BASE/app/m/qingcloud/code/records?i=1&user_id=$A_UID")
check "B 激活记录（伪造 user_id=A）不出现 A 卡密" not "MT03-TEST-0001" "$body"
body=$(curl -s -b "$JAR_B" "$BASE/app/m/qingcloud/workOrder/index?i=1&user_id=$A_UID")
check "B 工单列表（伪造 user_id=A）不出现 A 工单" not "MT03工单" "$body"
body=$(curl -s -b "$JAR_B" "$BASE/app/m/qingcloud/developer/index?i=1&user_id=$A_UID")
check "B 开发者中心（伪造 user_id=A）不显示 A 认证" not "MT03开发者" "$body"
body=$(curl -s -b "$JAR_B" "$BASE/app/m/qingcloud/auth/center?i=1&user_id=$A_UID")
check "B center（伪造 user_id=A）显示 B 自己" has "MT03UserB" "$body"
check "B center 不泄露 A 昵称" not "MT03UserA" "$body"

echo "=== 10. B 越权 JSON 写（激活 A 已用卡密/抢核销）==="
body=$(post "$JAR_B" "$BASE/app/m/qingcloud/code/activate?i=1" "code=MT03-TEST-0001")
checkj "B 激活已用卡密 → 无效或已被使用" '\u5361\u5bc6\u65e0\u6548\u6216\u5df2\u88ab\u4f7f\u7528' "$body"
OWNER=$(db "SELECT user_id FROM ims_cloud_code WHERE code='MT03-TEST-0001';")
code_ "卡密归属未被篡改（期望 $A_UID）" "$A_UID" "$OWNER"

echo "=== 11. A 带 user_id=99999 数据一致性 ==="
body=$(curl -s -b "$JAR_A" "$BASE/app/m/qingcloud/site/index?i=1&user_id=99999")
check "A site/index 带 user_id=99999 仍显示自己站点" has "MT03站点" "$body"
body=$(curl -s -b "$JAR_A" "$BASE/app/m/qingcloud/workOrder/index?i=1&user_id=99999")
check "A workOrder/index 带 user_id=99999 仍显示自己工单" has "MT03工单" "$body"

echo "=== 12. logout 闭环 ==="
body=$(curl -s -b "$JAR_A" -c "$JAR_A" "$BASE/app/m/qingcloud/auth/logout?i=1")
check "logout 提示已退出" has "已退出登录" "$body"
body=$(curl -s -b "$JAR_A" "$BASE/app/m/qingcloud/site/index?i=1")
check "logout 后 site/index → 请先登录" has "请先登录" "$body"

echo ""
echo "========== 结果: PASS=$PASS FAIL=$FAIL =========="
[ $FAIL -eq 0 ] && echo "ALL PASS" || echo "HAS FAILURES"

echo "=== 清理测试数据 ==="
db "DELETE FROM ims_cloud_code WHERE batch_no='MT03';"
db "DELETE FROM ims_cloud_website WHERE user_id IN ($A_UID,$B_UID);"
db "DELETE FROM ims_cloud_work_order WHERE user_id IN ($A_UID,$B_UID);"
db "DELETE FROM ims_cloud_developer WHERE user_id IN ($A_UID,$B_UID);"
db "DELETE FROM ims_cloud_user_log WHERE user_id IN ($A_UID,$B_UID);"
db "DELETE FROM ims_cloud_users WHERE user_id IN ($A_UID,$B_UID);"
db "DELETE FROM ims_mc_members WHERE mobile IN ('$PHONE_A','$PHONE_B');"
echo "清理完成（工单日志/反馈随 order 删除如留有孤行可忽略——测试库）"
db "DELETE FROM ims_cloud_work_log WHERE order_id NOT IN (SELECT id FROM ims_cloud_work_order);"
db "DELETE FROM ims_cloud_work_report WHERE order_id NOT IN (SELECT id FROM ims_cloud_work_order);"
rm -f "$JAR_A" "$JAR_B" "$JAR_N"
