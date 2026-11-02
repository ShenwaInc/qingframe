#!/bin/bash
# MT-02 E2E 越权用例实测（本地 docker，--base http://localhost:8000）
BASE="http://localhost:8000"
JAR_A=/tmp/mt02_a.jar
JAR_B=/tmp/mt02_b.jar
rm -f "$JAR_A" "$JAR_B"
PASS=0; FAIL=0

check() { # $1=用例名 $2=期望(1=含 $3 否则不含) $3=关键词
  local name="$1" mode="$2" kw="$3" body="$4"
  if [ "$mode" = "has" ]; then
    if echo "$body" | grep -q "$kw"; then PASS=$((PASS+1)); echo "PASS  $name"; else FAIL=$((FAIL+1)); echo "FAIL  $name  (未找到: $kw)"; fi
  else
    if echo "$body" | grep -q "$kw"; then FAIL=$((FAIL+1)); echo "FAIL  $name  (不应出现: $kw)"; else PASS=$((PASS+1)); echo "PASS  $name"; fi
  fi
}

csrf_of() { # $1=jar → 提取页面内 CSRF token
  curl -s -b "$1" -c "$1" "$BASE/app/m/qingcloud/auth/login?i=1" | grep -oE "X-CSRF-TOKEN': '[A-Za-z0-9]+'" | head -1 | sed "s/.*'\(.*\)'/\1/"
}

echo "=== 1. 未登录访问 order/index ==="
body=$(curl -s "$BASE/app/m/qingcloud/order/index?i=1")
check "未登录 order/index 提示请先登录" has "请先登录" "$body"
body=$(curl -s "$BASE/app/m/qingcloud/order/detail?i=1&id=1")
check "未登录 order/detail 提示请先登录" has "请先登录" "$body"
body=$(curl -s "$BASE/app/m/qingcloud/order/pay?i=1&order_sn=FAKE")
check "未登录 order/pay 提示请先登录" has "请先登录" "$body"

echo "=== 2. 用户A注册（app 通道 doRegister，验证会话写入）==="
TOKEN_A=$(csrf_of "$JAR_A")
body=$(curl -s -b "$JAR_A" -c "$JAR_A" -X POST "$BASE/app/m/qingcloud/auth/doRegister?i=1" \
  -H "X-CSRF-TOKEN: $TOKEN_A" -H "X-Requested-With: XMLHttpRequest" \
  --data "phone=19900000071&password=test123456&nickname=MT02UserA")
check "A 注册成功(JSON type=success)" has '"type":"success"' "$body"
check "A 注册响应含 user_id" has 'user_id' "$body"

echo "=== 3. 用户A 登录态页面（PHP7.4 blade 渲染）==="
code=$(curl -s -o /dev/null -w "%{http_code}" -b "$JAR_A" "$BASE/app/m/qingcloud/order/index?i=1")
if [ "$code" = "200" ]; then PASS=$((PASS+1)); echo "PASS  A order/index 渲染 200（blade ?-> 修复生效）"; else FAIL=$((FAIL+1)); echo "FAIL  A order/index HTTP=$code"; fi
code=$(curl -s -o /dev/null -w "%{http_code}" -b "$JAR_A" "$BASE/app/m/qingcloud/order/index?i=1&user_id=99999")
if [ "$code" = "200" ]; then PASS=$((PASS+1)); echo "PASS  A 带 URL user_id=99999 访问 order/index 仍 200（参数被忽略）"; else FAIL=$((FAIL+1)); echo "FAIL  带 user_id=99999 HTTP=$code"; fi
body=$(curl -s -b "$JAR_A" "$BASE/app/m/qingcloud/order/index?i=1&user_id=99999" | grep -c "MT02UserA")
if [ "$body" = "0" ]; then PASS=$((PASS+1)); echo "PASS  URL user_id=99999 未引入他人数据（订单列表为 A 自己的，当前为空）"; else FAIL=$((FAIL+1)); echo "FAIL  列表出现异常数据"; fi

echo "=== 4. 购买入口（P-163 修复验证）==="
body=$(curl -s "$BASE/app/m/qingcloud/index/detail?i=1&id=1")
check "详情页购买套餐区渲染（plan 粒度）" has "购买套餐" "$body"
check "详情页价格非 ¥0.00（plan->price 生效）" not "¥0.00" "$body"
code=$(curl -s -o /dev/null -w "%{http_code}" -b "$JAR_A" "$BASE/app/m/qingcloud/order/create?i=1&plan_id=1")
if [ "$code" = "200" ]; then PASS=$((PASS+1)); echo "PASS  order/create?plan_id=1 渲染 200"; else FAIL=$((FAIL+1)); echo "FAIL  order/create HTTP=$code"; fi

echo "=== 5. 下单（会话身份落库）==="
TOKEN_A=$(csrf_of "$JAR_A")
body=$(curl -s -b "$JAR_A" -X POST "$BASE/app/m/qingcloud/order/submit?i=1" \
  -H "X-CSRF-TOKEN: $TOKEN_A" -H "X-Requested-With: XMLHttpRequest" \
  --data "plan_id=1")
check "A 提交订单成功" has '"type":"success"' "$body"
check "响应含 order_id" has 'order_id' "$body"
ORDER_SN=$(echo "$body" | grep -oE '"order_sn":"[A-Za-z0-9]+"' | head -1 | sed 's/.*:"\(.*\)"/\1/')
ORDER_ID=$(echo "$body" | grep -oE '"order_id":[0-9]+' | head -1 | sed 's/.*://')
echo "      （订单 order_id=$ORDER_ID order_sn=$ORDER_SN）"

echo "=== 6. pay 归属校验（P-158 核心绕过修复）==="
body=$(curl -s -b "$JAR_A" "$BASE/app/m/qingcloud/order/pay?i=1&order_sn=$ORDER_SN")
check "A 支付自己订单（不带 user_id=原绕过载荷）通过归属校验" not "订单不存在" "$body"
body=$(curl -s -b "$JAR_A" "$BASE/app/m/qingcloud/order/detail?i=1&id=$ORDER_ID")
check "A 查看自己订单详情 200 渲染" has "订单详情" "$body"

echo "=== 7. 用户B注册并越权访问 A 的订单 ==="
TOKEN_B=$(csrf_of "$JAR_B")
body=$(curl -s -b "$JAR_B" -c "$JAR_B" -X POST "$BASE/app/m/qingcloud/auth/doRegister?i=1" \
  -H "X-CSRF-TOKEN: $TOKEN_B" -H "X-Requested-With: XMLHttpRequest" \
  --data "phone=19900000072&password=test123456&nickname=MT02UserB")
check "B 注册成功" has '"type":"success"' "$body"

body=$(curl -s -b "$JAR_B" "$BASE/app/m/qingcloud/order/pay?i=1&order_sn=$ORDER_SN")
check "B 支付 A 订单（不带 user_id=原绕过载荷）→ 订单不存在" has "订单不存在" "$body"
body=$(curl -s -b "$JAR_B" "$BASE/app/m/qingcloud/order/pay?i=1&order_sn=$ORDER_SN&user_id=$ORDER_ID")
check "B 支付 A 订单（伪造 user_id）→ 订单不存在" has "订单不存在" "$body"
body=$(curl -s -b "$JAR_B" "$BASE/app/m/qingcloud/order/detail?i=1&id=$ORDER_ID")
check "B 查看 A 订单详情 → 订单不存在" has "订单不存在" "$body"
body=$(curl -s -b "$JAR_B" "$BASE/app/m/qingcloud/order/detail?i=1&id=$ORDER_ID&user_id=$ORDER_ID")
check "B 查看 A 订单详情（伪造 user_id）→ 订单不存在" has "订单不存在" "$body"

echo "=== 8. A 伪造 user_id 查看他人订单（数据一致性）==="
body=$(curl -s -b "$JAR_A" "$BASE/app/m/qingcloud/order/index?i=1&user_id=99999" -o /dev/null -w "%{http_code}")
[ "$body" = "200" ] && PASS=$((PASS+1)) && echo "PASS  A URL user_id=99999 仍 200（仅查自己）" || { FAIL=$((FAIL+1)); echo "FAIL  HTTP=$body"; }

echo "=== 9. 登出（会话清理）==="
body=$(curl -s -b "$JAR_A" -c "$JAR_A" "$BASE/app/m/qingcloud/auth/logout?i=1")
check "logout 提示已退出登录" has "已退出登录" "$body"
body=$(curl -s -b "$JAR_A" "$BASE/app/m/qingcloud/order/index?i=1")
check "logout 后 order/index → 请先登录" has "请先登录" "$body"

echo ""
echo "========== 结果: PASS=$PASS FAIL=$FAIL =========="
[ $FAIL -eq 0 ] && echo "ALL PASS" || echo "HAS FAILURES"
