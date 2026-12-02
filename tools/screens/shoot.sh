#!/bin/zsh
# Screenshots for the wp.org plugin page (into .wordpress-org/), from the HTML that render.php wrote.
# Usage: tools/screens/shoot.sh <dir with builder.html, starters.html, report.html, settings.html, report.pdf>
set -e
DIR=${1:A}; ROOT=${0:A:h:h:h}; OUT=$ROOT/.wordpress-org
CH="/Applications/Google Chrome.app/Contents/MacOS/Google Chrome"
mkdir -p "$OUT"
# Same fixes for every page: draw checked boxes (headless Chrome skips WordPress's custom ones on file://),
# start the colour picker, neutral names, the builder with one block open.
FIX='<style>input[type=checkbox]:checked,input[type=radio]:checked{-webkit-appearance:auto!important;appearance:auto!important;accent-color:#2271b1;width:16px;height:16px}input[type=checkbox]:checked::before,input[type=radio]:checked::before{content:none!important}</style><script>window.addEventListener("load",function(){setTimeout(function(){
document.querySelectorAll("input[checked]").forEach(function(i){i.checked=true;});
if(window.jQuery&&jQuery.fn.wpColorPicker){jQuery(".recapkit-color").wpColorPicker();}
var a=document.querySelector(".recapkit-approvers label");if(a){a.lastChild.textContent=" Sam Lee";var b=a.cloneNode(true);b.lastChild.textContent=" Alex Kim";a.parentNode.insertBefore(b,a.nextSibling);a.parentNode.insertBefore(document.createTextNode(" "),b);}
var t=document.querySelectorAll(".hb-block .hb-toggle");if(t[3]){t[3].click();}
var c=document.querySelector("[name=active]");if(c){c.checked=true;}
window.scrollTo(0,0);},400);});</script>'
shot() { # name width height
	python3 -c "import sys;p=sys.argv[1];s=open(p).read();open(p,'w').write(s.replace('</body>',sys.argv[2]+'</body>',1))" "$DIR/$1.html" "$FIX"
	"$CH" --headless=new --disable-gpu --hide-scrollbars --force-device-scale-factor=2 --window-size=$2,$3 --virtual-time-budget=10000 --screenshot="$DIR/$1.png" "file://$DIR/$1.html" >/dev/null 2>&1
}
shot builder 1280 1240
shot report 1280 1240
shot starters 1280 700
shot settings 1280 1120
# 1: the PDF (cover and two pages side by side).
rm -rf "$DIR/pdf" && mkdir "$DIR/pdf"
"$ROOT/tests/.build/pdf2png" "$DIR/report.pdf" "$DIR/pdf/p" 2.0 >/dev/null
"$ROOT/tests/.build/montage" "$DIR/pdf.png" "$DIR/pdf/p-1.png" "$DIR/pdf/p-2.png" "$DIR/pdf/p-3.png"
i=1
for n in pdf builder report starters settings; do
	sips -s format png --resampleWidth 1600 "$DIR/$n.png" --out "$OUT/screenshot-$i.png" >/dev/null
	echo "screenshot-$i.png ($n): $(sips -g pixelWidth -g pixelHeight "$OUT/screenshot-$i.png" | awk '/pixel/{printf $2" "}')"
	i=$((i+1))
done
