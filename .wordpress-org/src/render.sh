#!/bin/sh
# Banner und Icons aus den HTML-Quellen rendern (Chrome headless), siehe LIESMICH.md.
cd "$(dirname "$0")"
shot() { google-chrome --headless=new --hide-scrollbars --window-size=$2 --screenshot="$3" "file://$PWD/$1" 2>/dev/null; }
shot banner-en.html 1544,500 ../banner-1544x500.png
shot banner-de.html 1544,500 ../banner-1544x500-de_DE.png
shot icon-256.html 256,256 ../icon-256x256.png
shot icon-128.html 128,128 ../icon-128x128.png
cp icon.svg ../icon.svg
python3 -I -c "
from PIL import Image
for s in ('', '-de_DE'):
    Image.open('../banner-1544x500%s.png' % s).resize((772, 250), Image.LANCZOS).save('../banner-772x250%s.png' % s)
"
