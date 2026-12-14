#!/bin/bash
[ -z "$1" ] && { echo "Uso: bash 2_assinar_A1.sh arquivo.pdf"; exit 1; }
read -r -p "Caminho do certificado .pfx: " PFX
OUT="${1%.pdf}_assinado.pdf"
python3 -m pyhanko sign addsig --field 1/50,50,300,110/Assinatura pkcs12 "$1" "$OUT" "$PFX" && echo "Salvo em: $OUT"
