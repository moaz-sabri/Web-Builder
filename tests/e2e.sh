#!/usr/bin/env bash
# End-to-end smoke test against a FRESH install (empty DB). Usage: tests/e2e.sh http://127.0.0.1:8080
# Needs: curl, php (to make a test image). Exits non-zero on any failure.
B="${1:-http://127.0.0.1:8080}"; A=$(mktemp); V=$(mktemp); IMG=$(mktemp --suffix=.jpg); TXT=$(mktemp --suffix=.jpg)
php -r '$i=imagecreatetruecolor(900,600);imagejpeg($i,$argv[1]);' "$IMG"; echo "not an image" > "$TXT"
pass=0; fail=0
ok(){ if [ "$2" = "1" ]; then pass=$((pass+1)); else fail=$((fail+1)); echo "FAIL: $1"; fi; }
has(){ grep -qF -- "$2" <<<"$1" && echo 1 || echo 0; }
hasnt(){ grep -qF -- "$2" <<<"$1" && echo 0 || echo 1; }
tok(){ grep -o 'name="_csrf" value="[a-f0-9]*"' | head -1 | sed 's/.*value="//;s/"//'; }
code(){ curl -s -o /dev/null -w '%{http_code}' "$@"; }
loc(){ curl -s -o /dev/null -w '%{redirect_url}' "$@"; }

# --- before setup everything redirects to /admin/setup
ok "redirect to setup" $(has "$(loc $B/)" "/admin/setup")
T=$(curl -s -c $A $B/admin/setup | tok)
K=$(php bin/console setup-token)
ok "setup needs the token" $(has "$(curl -s -b $A -c $A -L -d "_csrf=$T&token=wrong&name=x&site_type=shop&user=admin&pass=password123" $B/admin/setup)" "رمز الإعداد غير صحيح")
T=$(curl -s -b $A -c $A $B/admin/setup | tok)
ok "setup rejects short password" $(has "$(curl -s -b $A -c $A -L -d "_csrf=$T&token=$K&name=x&site_type=shop&user=admin&pass=short" $B/admin/setup)" "8 أحرف")
T=$(curl -s -b $A -c $A $B/admin/setup | tok)
ok "setup ok" $(has "$(loc -b $A -c $A -d "_csrf=$T&token=$K&name=موقع الاختبار&site_type=booking&user=admin&pass=password123" $B/admin/setup)" "/admin/login")
ok "setup locked after install" $(has "$(loc $B/admin/setup)" "/admin/login")

# --- public pages
H=$(curl -s -D /tmp/hdr $B/); ok "home 200" $([ "$(code $B/)" = 200 ] && echo 1 || echo 0)
ok "home rtl" $(has "$H" 'dir="rtl"'); ok "home has name" $(has "$H" 'موقع الاختبار')
ok "booking cta" $(has "$H" 'احجز موعدًا'); ok "csp header" $(has "$(cat /tmp/hdr)" "Content-Security-Policy")
ok "items page" $([ "$(code $B/items)" = 200 ] && echo 1 || echo 0); ok "404" $([ "$(code $B/nope)" = 404 ] && echo 1 || echo 0)
ok "item 404 when missing" $([ "$(code $B/items/999)" = 404 ] && echo 1 || echo 0)
ok "admin needs login" $(has "$(loc $B/admin)" "/admin/login"); ok "admin post needs login" $(has "$(loc -d x=1 $B/admin/items)" "/admin/login")

# --- login
T=$(curl -s -c $V $B/admin/login | tok)
ok "bad login" $(has "$(curl -s -b $V -c $V -L -d "_csrf=$T&user=admin&pass=wrongwrong" $B/admin/login)" "غير صحيحة")
T=$(curl -s -b $V -c $V $B/admin/login | tok)
ok "login ok" $(has "$(loc -b $V -c $V -d "_csrf=$T&user=admin&pass=password123" $B/admin/login)" "/admin")
ok "editor opens" $(has "$(curl -s -b $V $B/admin/pages/1)" "ed-block")
ok "add block" $(has "$(loc -b $V -d "_csrf=$(curl -s -b $V $B/admin | tok)&template=image.0&after=0" $B/admin/pages/1/blocks)" "/admin/blocks/")
BID=$(basename "$(loc -b $V -d "_csrf=$(curl -s -b $V $B/admin | tok)&template=image.0&after=0" $B/admin/pages/1/blocks)")
curl -s -b $V -o /dev/null -F "_csrf=$(curl -s -b $V $B/admin | tok)" -F "alt=صورة" -F "width=half" -F "src=@$IMG" $B/admin/blocks/$BID
ok "block image uploaded and shown" $(has "$(curl -s $B/)" "uploads/")
for p in admin/pages admin/pages/1 admin/pages/1/preview admin admin/help admin/settings admin/items admin/items/new admin/categories admin/inquiries; do ok "GET $p" $([ "$(code -b $V $B/$p)" = 200 ] && echo 1 || echo 0); done
T=$(curl -s -b $V $B/admin | tok)
ok "post without csrf blocked" $(has "$(loc -b $V -d "name=x" $B/admin/categories)" "/admin")
C1=$(curl -s -b $V -d "_csrf=$T&name=تصنيف" -o /dev/null -w '%{http_code}' $B/admin/categories); ok "category add" $([ "$C1" = 302 ] && echo 1 || echo 0)
ok "category listed" $(has "$(curl -s -b $V $B/admin/categories)" "تصنيف")

ok "help page content" $(has "$(curl -s -b $V $B/admin/help)" "البداية السريعة")
# --- items
R=$(curl -s -b $V -c $V -L -F "_csrf=$T" --form-string "title=<script>alert(1)</script>خدمة" -F "price=150" -F "category_id=1" -F "featured=1" -F "active=1" -F "orderable=1" -F "link=javascript:alert(1)" -F "image=@$IMG" $B/admin/items)
ok "item saved" $(has "$R" "تم الحفظ"); ok "xss escaped in admin" $(hasnt "$R" "<script>alert(1)</script>")
P=$(curl -s $B/items/1); ok "item page" $(has "$P" "&lt;script&gt;"); ok "item no raw script" $(hasnt "$P" "<script>alert(1)</script>")
ok "js: link dropped" $(hasnt "$P" "javascript:alert"); ok "booking form fields" $(has "$P" 'name="date_wanted"')
ok "image stored" $(has "$P" "/uploads/")
R=$(curl -s -b $V -c $V -L -F "_csrf=$T" -F "title=ملف مزيّف" -F "active=1" -F "image=@$TXT;type=image/jpeg" $B/admin/items); ok "fake image rejected" $(has "$R" "غير مدعومة")
ok "no empty title" $(has "$(curl -s -b $V -c $V -L -F "_csrf=$T" -F "title=" $B/admin/items)" "العنوان مطلوب")
ok "list filter q" $(has "$(curl -s "$B/items?q=%D8%AE%D8%AF%D9%85%D8%A9")" "خدمة"); ok "list filter none" $(has "$(curl -s "$B/items?q=zzzz")" "لا توجد نتائج")

# --- cache invalidation (edit reflected immediately)
curl -s -b $V -o /dev/null -F "_csrf=$T" -F "id=1" -F "title=خدمة معدّلة" -F "featured=1" -F "active=1" -F "orderable=1" $B/admin/items
ok "edit visible in list" $(has "$(curl -s $B/items)" "خدمة معدّلة")

# --- inquiries (booking)
S=$(mktemp); T2=$(curl -s -c $S $B/items/1 | tok); D=$(date -d '+3 day' +%F)
ok "booking: past date" $(has "$(curl -s -b $S -c $S -L -d "_csrf=$T2&item_id=1&name=سالم&phone=0555&date_wanted=2020-01-01" $B/inquire)" "تاريخًا صحيحًا")
ok "booking: no contact" $(has "$(curl -s -b $S -c $S -L -d "_csrf=$T2&item_id=1&name=سالم&date_wanted=$D" $B/inquire)" "رقم هاتف")
ok "inquiry csrf" $(has "$(curl -s -b $S -c $S -L -d "_csrf=bad&item_id=1&name=x&phone=1&date_wanted=$D" $B/inquire)" "انتهت الجلسة")
TRACK=$(loc -b $S -c $S -d "_csrf=$T2&item_id=1&name=سالم&phone=0555&date_wanted=$D&time_wanted=10:30&message=مرحبا" $B/inquire)
ok "booking ok, sent to tracking" $(has "$TRACK" "/track/")
TP=$(curl -s -b $S -c $S "$B/track/${TRACK##*/}")
ok "tracking: flash, QR" $(has "$TP" "تم استلام طلب الحجز"); ok "tracking: svg" $(has "$TP" "<svg xmlns"); ok "tracking: no personal data" $(hasnt "$TP" "0555")
ok "tracking: bad code is 404" $([ "$(code $B/track/00000000000000000000)" = 404 ] && echo 1 || echo 0)
curl -s -b $V -o /dev/null -F "_csrf=$T" -F "id=1" -F "title=خدمة معدّلة" -F "active=1" $B/admin/items; ok "order button off" $(hasnt "$(curl -s $B/items/1)" 'name="date_wanted"')
curl -s -b $V -o /dev/null -F "_csrf=$T" -F "id=1" -F "title=خدمة معدّلة" -F "featured=1" -F "active=1" -F "orderable=1" $B/admin/items
curl -s -b $S -o /dev/null -d "_csrf=$T2&item_id=1&name=zzspamzz&phone=1&date_wanted=$D&website=spam" $B/inquire
Q=$(curl -s -b $V $B/admin/inquiries); ok "inquiry in admin" $(has "$Q" "سالم"); ok "honeypot dropped" $(hasnt "$Q" "zzspamzz")
curl -s -b $V -o /dev/null -d "_csrf=$T" $B/admin/inquiries/1 -d status=ready -d note=zznote; ok "customer sees status and note" $(has "$(curl -s "$B/track/${TRACK##*/}")" "zznote")
curl -s -b $V -o /dev/null -d "_csrf=$T" $B/admin/inquiries/1 -d status=done; ok "status done" $(has "$(curl -s -b $V "$B/admin/inquiries?status=done")" "سالم")

# --- pages
ok "home blocks" $(has "$(curl -s $B/)" 'section-title')
ok "home slug redirects" $(has "$(loc $B/home)" "$B/")

# --- settings
curl -s -b $V -o /dev/null -F "_csrf=$T" -F "s[name]=اسم جديد" -F "s[site_type]=shop" -F "s[primary]=#116655" -F "s[accent]=notacolor" -F "s[theme]=dark" -F "s[lang]=en" -F "s[_admin_hash]=hack" --form-string "s[footer]=<i>f</i>" $B/admin/settings
H=$(curl -s $B/); ok "name changed" $(has "$H" "اسم جديد"); ok "primary applied" $(has "$H" "#116655"); ok "bad accent fallback" $(hasnt "$H" "notacolor")
ok "ltr" $(has "$H" 'dir="ltr"'); ok "dark" $(has "$H" 'data-bs-theme="dark"'); ok "shop cta" $(has "$H" "اطلب الآن" ); ok "footer escaped" $(has "$H" "&lt;i&gt;")
T3=$(mktemp); T4=$(curl -s -c $T3 $B/admin/login | tok); ok "hash not overwritten" $(has "$(loc -b $T3 -c $T3 -d "_csrf=$T4&user=admin&pass=password123" $B/admin/login)" "/admin")
# --- export / import
Z=$(mktemp --suffix=.zip); curl -s -b $V -o $Z $B/admin/transfer/export; ok "export is a zip" $([ "$(head -c 2 $Z)" = PK ] && echo 1 || echo 0)
curl -s -b $V -o /dev/null -F "_csrf=$T" -F "s[name]=اسم مؤقت" $B/admin/settings
ok "import needs confirm" $(has "$(curl -s -b $V -c $V -L -F "_csrf=$T" -F "archive=@$Z" $B/admin/transfer/import)" "أكّد")
ok "import ok" $(has "$(curl -s -b $V -c $V -L -F "_csrf=$T" -F "confirm=1" -F "archive=@$Z" $B/admin/transfer/import)" "تم استيراد الموقع")
ok "import restored name" $(has "$(curl -s $B/)" "اسم جديد")
ok "export is admin only" $(has "$(loc $B/admin/transfer/export)" "/admin/login")
# --- password change + logout
O=$(mktemp); T5=$(curl -s -c $O $B/admin/login | tok); curl -s -b $O -c $O -o /dev/null -d "_csrf=$T5&user=admin&pass=password123" $B/admin/login
ok "wrong current pw" $(has "$(curl -s -b $V -c $V -L -d "_csrf=$T&current=nope&new=newpassword9" $B/admin/password)" "غير صحيحة")
ok "pw changed" $(has "$(curl -s -b $V -c $V -L -d "_csrf=$T&current=password123&new=newpassword9" $B/admin/password)" "تم تغيير")
curl -s -b $V -c $V -o /dev/null -d "_csrf=$T" $B/admin/logout; ok "logged out" $(has "$(loc -b $V $B/admin)" "/admin/login")
T=$(curl -s -c $V $B/admin/login | tok); ok "new pw works" $(has "$(loc -b $V -c $V -d "_csrf=$T&user=admin&pass=newpassword9" $B/admin/login)" "/admin")
ok "other sessions signed out" $(has "$(loc -b $O $B/admin)" "/admin/login")
L=$(mktemp); for i in 1 2 3 4 5; do T=$(curl -s -b $L -c $L $B/admin/login | tok); curl -s -b $L -c $L -o /dev/null -d "_csrf=$T&user=admin&pass=wrongwrong" $B/admin/login; done
T=$(curl -s -b $L -c $L $B/admin/login | tok); ok "login locked after failures" $(has "$(curl -s -b $L -c $L -L -d "_csrf=$T&user=admin&pass=newpassword9" $B/admin/login)" "محاولات كثيرة")
echo; echo "passed=$pass failed=$fail"; [ "$fail" = 0 ]
