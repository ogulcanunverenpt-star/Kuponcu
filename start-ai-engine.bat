@echo off
setlocal
cd /d "%~dp0ai-engine" || exit /b 1

if not exist ".venv\Scripts\python.exe" (
    echo AI engine Python environment not found.
    echo Create ai-engine\.venv and install requirements.txt first.
    pause
    exit /b 1
)

curl.exe --fail --silent --max-time 2 http://127.0.0.1:8100/health | findstr /C:"Betly AI Engine" >nul
if not errorlevel 1 (
    echo Betly AI engine is already running on 127.0.0.1:8100.
    pause
    exit /b 0
)

echo Starting Betly AI engine on 127.0.0.1:8100.
echo Keep this window open while using predictions.
".venv\Scripts\python.exe" -m uvicorn app.main:app --host 127.0.0.1 --port 8100
set "result=%errorlevel%"
if not "%result%"=="0" (
    echo AI engine stopped with an error. Check the message above.
    pause
)
exit /b %result%
