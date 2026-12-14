@echo off
if "%~1"=="" (echo Arraste um PDF em cima deste arquivo. & pause & exit /b)
set /p LIB=Caminho da biblioteca do token (.dll): 
set "OUT=%~dpn1_assinado.pdf"
python -m pyhanko sign addsig --field 1/50,50,300,110/Assinatura pkcs11 --lib "%LIB%" "%~1" "%OUT%"
echo.
echo Salvo em: %OUT%
pause
