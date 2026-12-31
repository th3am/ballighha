$ErrorActionPreference = 'Stop'
$project = (Resolve-Path (Join-Path $PSScriptRoot '..')).Path
$patch = Join-Path $project 'patches/nativephp-android.patch'

Push-Location $project
try {
    git apply --reverse --check $patch 2>$null
    if ($LASTEXITCODE -eq 0) {
        Write-Host 'Android media patch is already applied.'
        exit 0
    }

    git apply --check $patch
    if ($LASTEXITCODE -ne 0) {
        throw 'Android project does not match the NativePHP patch. Check the installed NativePHP version.'
    }

    git apply $patch
    if ($LASTEXITCODE -ne 0) {
        throw 'Could not apply the Android media patch.'
    }

    Write-Host 'Android media patch applied.'
}
finally {
    Pop-Location
}
