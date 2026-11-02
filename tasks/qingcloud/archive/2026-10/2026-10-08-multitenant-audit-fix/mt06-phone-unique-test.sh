#!/bin/bash
# MT-06 / P-161 phone 唯一索引回归（本地 docker，BASE=http://localhost:8000，全宿主机执行）
# 用例：并发注册 1 成 1 拒（api / app 双独立会话）、顺序重复注册拒绝、库内唯一性断言
# 注：响应 JSON 中文为 \uXXXX 转义，中文断言同时匹配原文与转义形式
BASE="http://localhost:8000"
JAR_A=/tmp/mt06_a.jar
JAR_B=/tmp/mt06_b.jar
PASS=0; FAIL=0
MSG_DUP_RAW="该手机号已注册"
MSG_DUP_ESC='\\u8be5\\u624b\\u673a\\u53f7\\u5df2\\u6ce8\\u518c'

check() { # $1=用例名 $2=期望(1=含 $3 否则不含) $3=关键词(grep -E) $4=body
  local name="$1" mode="$2" kw="$3" body="$4"
  if [ "$mode" = "has" ]; then
    if echo "$body" | grep -qE "$kw"; then PASS=$((PASS+1)); echo "PASS  $name"; else FAIL=$((FAIL+1)); echo "FAIL  $name  (未找到: $kw)"; fi
  else
    if echo "$body" | grep -qE "$kw"; then FAIL=$((FAIL+1)); echo "FAIL  $name  (不应出现: $kw)"; else PASS=$((PASS+1)); echo "PASS  $name"; fi
  fi
}
KW_DUP="${MSG_DUP_RAW}|${MSG_DUP_ESC}"

db_cloud_users_cnt() { # $1=phone → cloud_users 行数
  docker exec qingframe-mysql sh -c "mysql -uroot -p\"\$MYSQL_ROOT_PASSWORD\" dev5_qingruyun -N -e \"SELECT COUNT(*) FROM ims_cloud_users WHERE phone='$1';\"" 2>/dev/null | tail -1
}

csrf_of() { # $1=jar → 页面内 CSRF token
  curl -s -b "$1" -c "$1" "$BASE/app/m/qingcloud/auth/login?i=1" | grep -oE "X-CSRF-TOKEN': '[A-Za-z0-9]+'" | head -1 | sed "s/.*'\(.*\)'/\1/"
}

echo "=== MT-06 P-161 phone 唯一索引回归 ==="

# --- 用例 1：api 通道并发（19110002013，双请求同号，宿主机双后台进程真并发）---
echo "--- 用例 1 api 通道并发注册 19110002013 ---"
curl -s -X POST "$BASE/api/m/qingcloud/account/register" -H "Content-Type: application/json" \
  -d '{"phone":"19110002013","password":"mt06pass123","nickname":"HEXMT06H"}' -o /tmp/mt06_h.json &
P1=$!
curl -s -X POST "$BASE/api/m/qingcloud/account/register" -H "Content-Type: application/json" \
  -d '{"phone":"19110002013","password":"mt06pass123","nickname":"HEXMT06I"}' -o /tmp/mt06_i.json &
P2=$!
wait $P1 $P2
R="H: $(cat /tmp/mt06_h.json 2>/dev/null)
I: $(cat /tmp/mt06_i.json 2>/dev/null)"
echo "$R"
CNT=$(echo "$R" | grep -o '"code":0' | wc -l)
if [ "$CNT" = "1" ]; then PASS=$((PASS+1)); echo "PASS  并发 api：双请求 1 成（code=0 恰一次）"; else FAIL=$((FAIL+1)); echo "FAIL  并发 api：code=0 出现 $CNT 次"; fi
check "并发 api：无 SQLSTATE 裸错误泄露" not "SQLSTATE" "$R"
check "并发 api：拒绝方为友好提示（该手机号已注册）" has "$KW_DUP" "$R"
CNT=$(db_cloud_users_cnt 19110002013)
if [ "$CNT" = "1" ]; then PASS=$((PASS+1)); echo "PASS  库内断言：cloud_users 该号恰好 1 行"; else FAIL=$((FAIL+1)); echo "FAIL  库内断言：cloud_users 该号 $CNT 行"; fi

# --- 用例 2：app 通道并发（19110002015，双独立会话各取 CSRF）---
echo "--- 用例 2 app 通道并发注册 19110002015（双独立会话）---"
rm -f "$JAR_A" "$JAR_B"
TOKEN_A=$(csrf_of "$JAR_A")
TOKEN_B=$(csrf_of "$JAR_B")
if [ -z "$TOKEN_A" ] || [ -z "$TOKEN_B" ]; then FAIL=$((FAIL+1)); echo "FAIL  app 通道 CSRF token 获取失败"; else PASS=$((PASS+1)); echo "PASS  app 通道双会话 CSRF token 获取"; fi
curl -s -b "$JAR_A" -c "$JAR_A" -X POST "$BASE/app/m/qingcloud/auth/doRegister?i=1" \
  -H "X-CSRF-TOKEN: $TOKEN_A" -H "X-Requested-With: XMLHttpRequest" \
  --data "phone=19110002015&password=mt06pass123&nickname=HEXMT06J" -o /tmp/mt06_j.json &
P1=$!
curl -s -b "$JAR_B" -c "$JAR_B" -X POST "$BASE/app/m/qingcloud/auth/doRegister?i=1" \
  -H "X-CSRF-TOKEN: $TOKEN_B" -H "X-Requested-With: XMLHttpRequest" \
  --data "phone=19110002015&password=mt06pass123&nickname=HEXMT06K" -o /tmp/mt06_k.json &
P2=$!
wait $P1 $P2
R="J: $(cat /tmp/mt06_j.json 2>/dev/null)
K: $(cat /tmp/mt06_k.json 2>/dev/null)"
echo "$R"
CNT=$(echo "$R" | grep -o '"type":"success"' | wc -l)
if [ "$CNT" = "1" ]; then PASS=$((PASS+1)); echo "PASS  并发 app：双请求 1 成（success 恰一次）"; else FAIL=$((FAIL+1)); echo "FAIL  并发 app：success 出现 $CNT 次"; fi
check "并发 app：无 SQLSTATE 裸错误泄露" not "SQLSTATE" "$R"
check "并发 app：拒绝方为友好提示（该手机号已注册）" has "$KW_DUP" "$R"
CNT=$(db_cloud_users_cnt 19110002015)
if [ "$CNT" = "1" ]; then PASS=$((PASS+1)); echo "PASS  库内断言：cloud_users 该号恰好 1 行"; else FAIL=$((FAIL+1)); echo "FAIL  库内断言：cloud_users 该号 $CNT 行"; fi

# --- 用例 3：顺序重复注册（exists() 常规路径不回归）---
echo "--- 用例 3 顺序重复注册 19110002013 ---"
R=$(curl -s -X POST "$BASE/api/m/qingcloud/account/register" -H "Content-Type: application/json" -d '{"phone":"19110002013","password":"mt06pass123","nickname":"HEXMT06L"}')
echo "$R"
check "顺序重复：友好拒绝" has "$KW_DUP" "$R"
CNT=$(db_cloud_users_cnt 19110002013)
if [ "$CNT" = "1" ]; then PASS=$((PASS+1)); echo "PASS  库内断言：仍为 1 行"; else FAIL=$((FAIL+1)); echo "FAIL  库内断言：变 $CNT 行"; fi

echo "=== 结果：$PASS PASS / $FAIL FAIL ==="
exit $FAIL
