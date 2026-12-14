@echo off
if "%~1"=="" (echo Arraste um PDF em cima deste arquivo. & pause & exit /b)
set /p PFX=Caminho do certificado .pfx: 
set "OUT=%~dpn1_assinado.pdf"
python -m pyhanko sign addsig --field 1/50,50,300,110/Assinatura pkcs12 "%~1" "%OUT%" "%PFX%"
echo.
echo Salvo em: %OUT%
pause
