#!/bin/bash
[ -z "$1" ] && { echo "Uso: bash 3_assinar_A3.sh arquivo.pdf"; exit 1; }
read -r -p "Caminho da biblioteca do token (.so/.dylib): " LIB
OUT="${1%.pdf}_assinado.pdf"
python3 -m pyhanko sign addsig --field 1/50,50,300,110/Assinatura pkcs11 --lib "$LIB" "$1" "$OUT" && echo "Salvo em: $OUT"
