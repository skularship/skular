#!/bin/bash
# fetch.sh NAME URL : saves riset2/NAME.html|pdf and NAME.txt
D=/tmp/claude-0/s/259968571950/scratchpad/riset2
name=$1; url=$2; out="$D/$name.raw"
code=$(curl -sL --max-time 45 -o "$out" -w '%{http_code}' "$url")
if [ "$code" != "200" ]; then
  code=$(curl -sL --http1.1 --max-time 45 -A "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Safari/537.36" -H "Accept: text/html,application/xhtml+xml,application/pdf" -H "Accept-Language: id,en;q=0.9" -o "$out" -w '%{http_code}' "$url")
fi
[ -s "$out" ] || { echo "$name $code EMPTY"; exit 0; }
if file "$out" | grep -q PDF; then mv "$out" "$D/$name.pdf"; pdftotext -layout "$D/$name.pdf" "$D/$name.txt" 2>/dev/null; else mv "$out" "$D/$name.html"; python3 -I /tmp/claude-0/s/259968571950/tools/totext.py "$D/$name.html" > "$D/$name.txt"; fi
echo "$name $code $(wc -c < $D/$name.txt)B"
