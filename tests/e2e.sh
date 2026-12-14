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
ok "setup rejects short password" $(has "$(curl -s -b $A -c $A -L -d "_csrf=$T&name=x&site_type=shop&user=admin&pass=short" $B/admin/setup)" "8 أحرف")
T=$(curl -s -b $A -c $A $B/admin/setup | tok)
ok "setup ok" $(has "$(loc -b $A -c $A -d "_csrf=$T&name=موقع الاختبار&site_type=booking&user=admin&pass=password123" $B/admin/setup)" "/admin/login")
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
for p in admin admin/help admin/settings admin/sections admin/sections/1 admin/items admin/items/new admin/categories admin/inquiries; do ok "GET $p" $([ "$(code -b $V $B/$p)" = 200 ] && echo 1 || echo 0); done
T=$(curl -s -b $V $B/admin | tok)
ok "post without csrf blocked" $(has "$(loc -b $V -d "name=x" $B/admin/categories)" "/admin")
C1=$(curl -s -b $V -d "_csrf=$T&name=تصنيف" -o /dev/null -w '%{http_code}' $B/admin/categories); ok "category add" $([ "$C1" = 302 ] && echo 1 || echo 0)
ok "category listed" $(has "$(curl -s -b $V $B/admin/categories)" "تصنيف")

ok "help page content" $(has "$(curl -s -b $V $B/admin/help)" "البداية السريعة")
# --- items
R=$(curl -s -b $V -c $V -L -F "_csrf=$T" --form-string "title=<script>alert(1)</script>خدمة" -F "price=150" -F "category_id=1" -F "featured=1" -F "active=1" -F "link=javascript:alert(1)" -F "image=@$IMG" $B/admin/items)
ok "item saved" $(has "$R" "تم الحفظ"); ok "xss escaped in admin" $(hasnt "$R" "<script>alert(1)</script>")
P=$(curl -s $B/items/1); ok "item page" $(has "$P" "&lt;script&gt;"); ok "item no raw script" $(hasnt "$P" "<script>alert(1)</script>")
ok "js: link dropped" $(hasnt "$P" "javascript:alert"); ok "booking form fields" $(has "$P" 'name="date_wanted"')
ok "image stored" $(has "$P" "/uploads/")
R=$(curl -s -b $V -c $V -L -F "_csrf=$T" -F "title=ملف مزيّف" -F "active=1" -F "image=@$TXT;type=image/jpeg" $B/admin/items); ok "fake image rejected" $(has "$R" "غير مدعومة")
ok "no empty title" $(has "$(curl -s -b $V -c $V -L -F "_csrf=$T" -F "title=" $B/admin/items)" "العنوان مطلوب")
ok "list filter q" $(has "$(curl -s "$B/items?q=%D8%AE%D8%AF%D9%85%D8%A9")" "خدمة"); ok "list filter none" $(has "$(curl -s "$B/items?q=zzzz")" "لا توجد نتائج")

# --- cache invalidation (edit reflected immediately)
curl -s -b $V -o /dev/null -F "_csrf=$T" -F "id=1" -F "title=خدمة معدّلة" -F "featured=1" -F "active=1" $B/admin/items
ok "edit visible on home" $(has "$(curl -s $B/)" "خدمة معدّلة")

# --- inquiries (booking)
S=$(mktemp); T2=$(curl -s -c $S $B/items/1 | tok); D=$(date -d '+3 day' +%F)
ok "booking: past date" $(has "$(curl -s -b $S -c $S -L -d "_csrf=$T2&item_id=1&name=سالم&phone=0555&date_wanted=2020-01-01" $B/inquire)" "تاريخًا صحيحًا")
ok "booking: no contact" $(has "$(curl -s -b $S -c $S -L -d "_csrf=$T2&item_id=1&name=سالم&date_wanted=$D" $B/inquire)" "رقم هاتف")
ok "inquiry csrf" $(has "$(curl -s -b $S -c $S -L -d "_csrf=bad&item_id=1&name=x&phone=1&date_wanted=$D" $B/inquire)" "انتهت الجلسة")
ok "booking ok" $(has "$(curl -s -b $S -c $S -L -d "_csrf=$T2&item_id=1&name=سالم&phone=0555&date_wanted=$D&time_wanted=10:30&message=مرحبا" $B/inquire)" "تم استلام طلب الحجز")
curl -s -b $S -o /dev/null -d "_csrf=$T2&item_id=1&name=zzspamzz&phone=1&date_wanted=$D&website=spam" $B/inquire
Q=$(curl -s -b $V $B/admin/inquiries); ok "inquiry in admin" $(has "$Q" "سالم"); ok "honeypot dropped" $(hasnt "$Q" "zzspamzz")
curl -s -b $V -o /dev/null -d "_csrf=$T" $B/admin/inquiries/1 -d status=done; ok "status done" $(has "$(curl -s -b $V "$B/admin/inquiries?status=done")" "سالم")

# --- sections
ok "section add" $(has "$(loc -b $V -d "_csrf=$T&type=gallery" $B/admin/sections/add)" "/admin/sections/")
G=$(curl -s -b $V -c $V -L -F "_csrf=$T" -F "title=معرضنا" -F "enabled=1" -F "file_images[]=@$IMG" -F "file_images[]=@$IMG" $B/admin/sections/7)
ok "gallery saved" $(has "$G" "تم الحفظ"); ok "gallery shown" $([ "$(curl -s $B/ | grep -c 'loading="lazy"')" -ge 2 ] && echo 1 || echo 0)
curl -s -b $V -o /dev/null -F "_csrf=$T" -F "title=الغلاف" -F "enabled=1" -F "f[headline]=عنوان <b>x</b>" -F "f[layout]=split" -F "f[cta_url]=javascript:alert(1)" -F "file_image=@$IMG" $B/admin/sections/1
H=$(curl -s $B/); ok "hero escaped" $(has "$H" "&lt;b&gt;x&lt;/b&gt;"); ok "hero js url dropped" $(hasnt "$H" "javascript:"); ok "hero split" $(has "$H" "hero-img")
curl -s -b $V -o /dev/null -F "_csrf=$T" -F "title=مزايا" -F "enabled=1" -F "f[list]=⭐ | سريع | وصف
🚀 | آمن | وصف2" $B/admin/sections/4 ; ok "features lines" $(has "$(curl -s $B/)" "وصف2")
curl -s -b $V -o /dev/null -d "_csrf=$T&dir=up" $B/admin/sections/3/move; curl -s -b $V -o /dev/null -d "_csrf=$T" $B/admin/sections/7/delete
ok "section deleted" $([ "$(code -b $V $B/admin/sections/7)" = 302 ] && echo 1 || echo 0)
curl -s -b $V -o /dev/null -F "_csrf=$T" -F "title=عن" -F "f[body]=x" $B/admin/sections/2; ok "disabled section hidden" $(hasnt "$(curl -s $B/)" 'id="about"')

# --- settings
curl -s -b $V -o /dev/null -F "_csrf=$T" -F "s[name]=اسم جديد" -F "s[site_type]=shop" -F "s[primary]=#116655" -F "s[accent]=notacolor" -F "s[theme]=dark" -F "s[lang]=en" -F "s[_admin_hash]=hack" --form-string "s[footer]=<i>f</i>" $B/admin/settings
H=$(curl -s $B/); ok "name changed" $(has "$H" "اسم جديد"); ok "primary applied" $(has "$H" "#116655"); ok "bad accent fallback" $(hasnt "$H" "notacolor")
ok "ltr" $(has "$H" 'dir="ltr"'); ok "dark" $(has "$H" 'data-bs-theme="dark"'); ok "shop cta" $(has "$H" "اطلب الآن" ); ok "footer escaped" $(has "$H" "&lt;i&gt;")
T3=$(mktemp); T4=$(curl -s -c $T3 $B/admin/login | tok); ok "hash not overwritten" $(has "$(loc -b $T3 -c $T3 -d "_csrf=$T4&user=admin&pass=password123" $B/admin/login)" "/admin")
# --- password change + logout
ok "wrong current pw" $(has "$(curl -s -b $V -c $V -L -d "_csrf=$T&current=nope&new=newpassword9" $B/admin/password)" "غير صحيحة")
ok "pw changed" $(has "$(curl -s -b $V -c $V -L -d "_csrf=$T&current=password123&new=newpassword9" $B/admin/password)" "تم تغيير")
curl -s -b $V -c $V -o /dev/null -d "_csrf=$T" $B/admin/logout; ok "logged out" $(has "$(loc -b $V $B/admin)" "/admin/login")
T=$(curl -s -c $V $B/admin/login | tok); ok "new pw works" $(has "$(loc -b $V -c $V -d "_csrf=$T&user=admin&pass=newpassword9" $B/admin/login)" "/admin")
echo; echo "passed=$pass failed=$fail"; [ "$fail" = 0 ]
