#!/bin/bash
# MT-05 E2E 免疫用例实测（方案A：账户链钉死 SITEACID）——本地 docker，BASE=http://localhost:8000
# 前置：.env APP_UNIACID=1（已授权调整），本地库存在平台 uniacid=1/2/3
# 修复前对照：注册@i=1 后登录@i=2 → "账号不存在"（mc_members 按请求平台解析）
BASE="http://localhost:8000"
JAR=/tmp/mt05_a.jar
TJAR=/tmp/mt05_t.jar
rm -f "$JAR" "$TJAR"
PHONE_A=19900000075   # app 通道注册（@i=1）
PHONE_B=19900000076   # api 通道注册（@i=2，验证注册侧钉平台）
PASS=0; FAIL=0

check() { # $1=用例名 $2=期望(1=含 $3 否则不含) $3=关键词
  local name="$1" mode="$2" kw="$3" body="$4"
  if [ "$mode" = "has" ]; then
    if echo "$body" | grep -qF "$kw"; then PASS=$((PASS+1)); echo "PASS  $name"; else FAIL=$((FAIL+1)); echo "FAIL  $name  (未找到: $kw)"; fi
  else
    if echo "$body" | grep -qF "$kw"; then FAIL=$((FAIL+1)); echo "FAIL  $name  (不应出现: $kw)"; else PASS=$((PASS+1)); echo "PASS  $name"; fi
  fi
}

sql() { docker exec qingframe-mysql mysql -uroot -proot -N dev5_qingruyun -e "$1" 2>/dev/null | grep -v "Warning"; }

csrf_of() { # $1=jar $2=i → 提取页面内 CSRF token
  curl -s -b "$1" -c "$1" "$BASE/app/m/qingcloud/auth/login?i=$2" | grep -oE "X-CSRF-TOKEN': '[A-Za-z0-9]+'" | head -1 | sed "s/.*'\(.*\)'/\1/"
}

app_login() { # $1=手机号 $2=密码 $3=i（带会话 jar 的 app 通道 doLogin）
  local jar=/tmp/mt05_login_$3.jar
  rm -f "$jar"
  local token=$(csrf_of "$jar" "$3")
  curl -s -b "$jar" -c "$jar" -X POST "$BASE/app/m/qingcloud/auth/doLogin?i=$3" \
    -H "X-CSRF-TOKEN: $token" -H "X-Requested-With: XMLHttpRequest" \
    --data "account=$1&password=$2"
  rm -f "$jar"
}

echo "=== 0. 环境前置 ==="
sql "DELETE FROM ims_cloud_users WHERE phone IN ($PHONE_A,$PHONE_B); DELETE FROM ims_mc_members WHERE mobile IN ($PHONE_A,$PHONE_B);" >/dev/null
echo "（已清理同号历史残留）"

echo "=== 1. app 通道注册@i=1 ==="
TOKEN=$(csrf_of "$JAR" 1)
body=$(curl -s -b "$JAR" -c "$JAR" -X POST "$BASE/app/m/qingcloud/auth/doRegister?i=1" \
  -H "X-CSRF-TOKEN: $TOKEN" -H "X-Requested-With: XMLHttpRequest" \
  --data "phone=$PHONE_A&password=test123456&nickname=MT05UserA")
check "A 注册@i=1 成功" has '"type":"success"' "$body"

echo "=== 2. 注册落库钉平台核验（mc_members.uniacid 必须=1）==="
UNI=$(sql "SELECT uniacid FROM ims_mc_members WHERE mobile='$PHONE_A';")
[ "$UNI" = "1" ] && { PASS=$((PASS+1)); echo "PASS  A 口令档落平台1（钉 SITEACID 生效）"; } || { FAIL=$((FAIL+1)); echo "FAIL  A 口令档 uniacid=[$UNI]（期望 1）"; }

echo "=== 3. 免疫核心：换平台登录 ==="
body=$(app_login "$PHONE_A" "test123456" 1)
check "登录@i=1 正密码成功" has '"type":"success"' "$body"
for I in 2 3; do
  body=$(app_login "$PHONE_A" "test123456" $I)
  check "登录@i=$I 正密码成功（修复前=账号不存在，免疫核心）" has '"type":"success"' "$body"
done

echo "=== 4. 口令档解析恒定（错密码@i=2 → 密码错误，证明在钉平台找到口令档）==="
body=$(app_login "$PHONE_A" "wrongpass123" 2)
check "@i=2 错密码 → 密码错误（非账号不存在）" has '\u5bc6\u7801\u9519\u8bef' "$body"
check "@i=2 错密码未误报账号不存在" not '\u8d26\u53f7\u4e0d\u5b58\u5728' "$body"

echo "=== 5. api 通道注册@i=2（注册侧钉平台核验）==="
body=$(curl -s -X POST "$BASE/api/m/qingcloud/account/register?i=2" \
  --data "phone=$PHONE_B&password=test123456&nickname=MT05UserB")
check "B api 注册@i=2 成功" has '"code":0' "$body"
UNI=$(sql "SELECT uniacid FROM ims_mc_members WHERE mobile='$PHONE_B';")
[ "$UNI" = "1" ] && { PASS=$((PASS+1)); echo "PASS  B 口令档落平台1（请求 i=2 不漂移）"; } || { FAIL=$((FAIL+1)); echo "FAIL  B 口令档 uniacid=[$UNI]（期望 1）"; }

echo "=== 6. api 通道登录@i=2 + token 可用 ==="
body=$(curl -s -X POST "$BASE/api/m/qingcloud/account/login?i=2" \
  --data "account=$PHONE_B&password=test123456")
check "api 登录@i=2 成功" has '"code":0' "$body"
TOKEN_API=$(echo "$body" | grep -oE '"token":"[a-f0-9]{32}"' | head -1 | sed 's/.*:"\(.*\)"/\1/')
body=$(curl -s -H "x-auth-token: $TOKEN_API" "$BASE/api/m/qingcloud/account/profile?i=2")
check "profile@i=2 token 可用（200/code=0）" has '"code":0' "$body"

echo "=== 7. 清理测试数据 ==="
sql "DELETE l FROM ims_cloud_user_log l JOIN ims_cloud_users u ON l.user_id=u.user_id WHERE u.phone IN ('$PHONE_A','$PHONE_B');"
sql "DELETE FROM ims_cloud_users WHERE phone IN ('$PHONE_A','$PHONE_B');"
sql "DELETE FROM ims_mc_members WHERE mobile IN ('$PHONE_A','$PHONE_B');"
LEFT=$(sql "SELECT COUNT(*) FROM ims_cloud_users WHERE phone IN ('$PHONE_A','$PHONE_B');")
[ "$LEFT" = "0" ] && { PASS=$((PASS+1)); echo "PASS  测试数据清理完成"; } || { FAIL=$((FAIL+1)); echo "FAIL  残留 $LEFT 行"; }
rm -f "$JAR" "$TJAR"

echo ""
echo "========== 结果: PASS=$PASS FAIL=$FAIL =========="
[ $FAIL -eq 0 ] && echo "ALL PASS" || echo "HAS FAILURES"
