[CmdletBinding()]
param(
    [string] $ConfigPath = (Join-Path $PSScriptRoot 'publish-internal-android.local.psd1'),

    [Parameter(Mandatory)]
    [string] $ApkPath,

    [Parameter(Mandatory)]
    [ValidateRange(1, 2147483647)]
    [int] $ExpectedVersionCode,

    [Parameter(Mandatory)]
    [ValidateNotNullOrEmpty()]
    [string] $ExpectedVersionName,

    [AllowEmptyString()]
    [string] $ReleaseNotes = '',

    [switch] $ValidateOnly
)

Set-StrictMode -Version Latest
$ErrorActionPreference = 'Stop'
$PSNativeCommandUseErrorActionPreference = $false

$config = Import-PowerShellDataFile -LiteralPath $ConfigPath
$expectedPackage = 'com.tameer.client'
$expectedSigner = ([string] $config['ExpectedCertificateSha256']) -replace '[:\s]', ''
if ($expectedSigner -notmatch '^[0-9a-fA-F]{64}$') {
    throw 'Set ExpectedCertificateSha256 to the installed internal app signing certificate SHA-256 fingerprint.'
}

$sdkRoot = [string] $config['AndroidSdkRoot']
if (-not $sdkRoot) {
    $sdkRoot = @($env:ANDROID_SDK_ROOT, $env:ANDROID_HOME, (Join-Path $env:LOCALAPPDATA 'Android\Sdk')) |
        Where-Object { $_ -and (Test-Path -LiteralPath $_ -PathType Container) } |
        Select-Object -First 1
}
if (-not $sdkRoot) {
    throw 'Set AndroidSdkRoot in the publish configuration to your Android SDK directory.'
}

$buildToolsRoot = Join-Path $sdkRoot 'build-tools'
$buildToolsVersion = [string] $config['BuildToolsVersion']
if (-not $buildToolsVersion) {
    $buildToolsVersion = Get-ChildItem -LiteralPath $buildToolsRoot -Directory |
        Where-Object { $_.Name -match '^[0-9]+\.[0-9]+\.[0-9]+$' } |
        Sort-Object { [version] $_.Name } -Descending |
        Select-Object -First 1 -ExpandProperty Name
}
if (-not $buildToolsVersion) {
    throw 'Install Android SDK Build-Tools or set BuildToolsVersion in the publish configuration.'
}
$buildTools = Join-Path $buildToolsRoot $buildToolsVersion
$aapt = Join-Path $buildTools 'aapt.exe'
$apkSigner = Join-Path $buildTools 'lib\apksigner.jar'
if (-not (Test-Path -LiteralPath $aapt -PathType Leaf) -or
    -not (Test-Path -LiteralPath $apkSigner -PathType Leaf)) {
    throw "Android SDK Build-Tools are incomplete at $buildTools."
}

$javaHome = [string] $config['JavaHome']
if (-not $javaHome) {
    $javaHome = $env:JAVA_HOME
}
if ($javaHome) {
    $java = Join-Path $javaHome 'bin\java.exe'
} else {
    $javaCommand = Get-Command java.exe -CommandType Application -ErrorAction SilentlyContinue |
        Select-Object -First 1
    if ($javaCommand) {
        $java = $javaCommand.Source
    } else {
        $java = Join-Path $env:ProgramFiles 'Android\Android Studio\jbr\bin\java.exe'
    }
}
if (-not (Test-Path -LiteralPath $java -PathType Leaf)) {
    throw 'Set JavaHome in the publish configuration to your JDK or Android Studio jbr directory.'
}

$sourceApk = Get-Item -LiteralPath $ApkPath
if ($sourceApk.PSIsContainer) {
    throw 'ApkPath must be an APK file.'
}

if (-not $ValidateOnly) {
    $sshHost = [string] $config['SshHost']
    $sshUser = [string] $config['SshUser']
    $sshPort = [int] $config['SshPort']
    $remoteDirectory = ([string] $config['RemoteDirectory']).TrimEnd('/')
    if ($sshHost -notmatch '^[a-zA-Z0-9][a-zA-Z0-9.-]*$' -or
        $sshUser -notmatch '^[a-zA-Z_][a-zA-Z0-9_.-]*$' -or
        $sshPort -lt 1 -or $sshPort -gt 65535) {
        throw 'Configure a valid SSH host, user, and port.'
    }
    # SSH combines its remote command arguments into a shell string.
    # Accept only portable, literal path components for both SSH and SCP.
    if ($remoteDirectory -notmatch '^(/[A-Za-z0-9_][A-Za-z0-9._-]*)+$') {
        throw 'RemoteDirectory must be an absolute Linux path with portable path components.'
    }

    $baseUriText = [string] $config['BaseUri']
    [uri] $baseUri = $null
    if (-not [uri]::TryCreate($baseUriText, [UriKind]::Absolute, [ref] $baseUri) -or
        -not $baseUri.Host -or $baseUri.UserInfo -or $baseUri.Query -or $baseUri.Fragment -or
        $baseUriText -match '^[A-Za-z][A-Za-z0-9+.-]*://[^/?#]*@') {
        throw 'BaseUri must be an absolute directory URL without credentials, query, or fragment.'
    }

    $isCompanyVmHttp = $baseUri.Scheme -eq 'http' -and $baseUri.IsDefaultPort -and
        $baseUriText -match '^http://192\.168\.220\.17(?::80)?(?:/|$)'
    if ($baseUri.Scheme -ne 'https' -and -not $isCompanyVmHttp) {
        throw 'BaseUri must use HTTPS or HTTP on 192.168.220.17 port 80.'
    }

    $ssh = (Get-Command ssh -CommandType Application | Select-Object -First 1).Source
    $scp = (Get-Command scp -CommandType Application | Select-Object -First 1).Source
    $identityArguments = @()
    if ($config['SshIdentityFile']) {
        $identity = Get-Item -LiteralPath ([string] $config['SshIdentityFile'])
        if ($identity.PSIsContainer) {
            throw 'SshIdentityFile must point to an SSH key file.'
        }
        $identityArguments = @('-i', $identity.FullName)
    }
}

$publishId = [Guid]::NewGuid().ToString('N')
$stageName = ".tameer-publish-$publishId"
$stageDirectory = Join-Path ([IO.Path]::GetTempPath()) $stageName
$stagedApk = Join-Path $stageDirectory "$stageName.apk"
$stagedManifest = Join-Path $stageDirectory "$stageName.json"
New-Item -ItemType Directory -Path $stageDirectory | Out-Null

try {
    Copy-Item -LiteralPath $sourceApk.FullName -Destination $stagedApk
    $badging = & $aapt dump badging $stagedApk
    if ($LASTEXITCODE -ne 0) {
        throw 'Android aapt could not read the APK manifest.'
    }

    $packagePattern = "^package: name='([^']+)' versionCode='([0-9]+)' versionName='([^']*)'"
    $packageInfo = $badging | Select-String -Pattern $packagePattern | Select-Object -First 1
    if (-not $packageInfo) {
        throw 'Could not read package name and version from the APK.'
    }
    $apkInfo = $packageInfo.Matches[0].Groups
    if ($apkInfo[1].Value -cne $expectedPackage) {
        throw "APK package is $($apkInfo[1].Value). Expected $expectedPackage."
    }
    if ($apkInfo[2].Value -cne $ExpectedVersionCode.ToString([cultureinfo]::InvariantCulture) -or
        $apkInfo[3].Value -cne $ExpectedVersionName) {
        throw "APK version is $($apkInfo[3].Value) ($($apkInfo[2].Value)). Expected $ExpectedVersionName ($ExpectedVersionCode)."
    }

    $certificates = & $java -jar $apkSigner verify --print-certs $stagedApk
    if ($LASTEXITCODE -ne 0) {
        throw 'Android apksigner could not verify the APK signature.'
    }
    $signers = @($certificates | Select-String -Pattern '^Signer #[0-9]+ certificate SHA-256 digest:\s*([0-9a-fA-F]{64})\s*$')
    if ($signers.Count -ne 1) {
        throw 'Expected exactly one APK signing certificate.'
    }
    $apkSignerFingerprint = $signers[0].Matches[0].Groups[1].Value
    if ($apkSignerFingerprint -ine $expectedSigner) {
        throw "APK signer $apkSignerFingerprint does not match the pinned certificate."
    }

    $sha256 = (Get-FileHash -LiteralPath $stagedApk -Algorithm SHA256).Hash.ToLowerInvariant()
    Write-Host "Verified $expectedPackage $ExpectedVersionName ($ExpectedVersionCode)."
    Write-Host "APK SHA-256 $sha256"
    if ($ValidateOnly) {
        return
    }

    $apkName = "tameer-internal-v$ExpectedVersionCode.apk"
    $apkUrl = "$($baseUri.AbsoluteUri.TrimEnd('/'))/$apkName"
    $manifest = [ordered] @{
        versionCode = $ExpectedVersionCode
        versionName = $ExpectedVersionName
        apkUrl = $apkUrl
        releaseNotes = $ReleaseNotes
        sha256 = $sha256
    }
    $json = ($manifest | ConvertTo-Json) + [Environment]::NewLine
    if ([Text.Encoding]::UTF8.GetByteCount($json) -gt (32 * 1024)) {
        throw 'The update manifest exceeds 32 KiB. Shorten the release notes.'
    }
    [IO.File]::WriteAllText($stagedManifest, $json, [Text.UTF8Encoding]::new($false))

    $sshTarget = "$sshUser@$sshHost"
    $scpTarget = "{0}:{1}/" -f $sshTarget, $remoteDirectory
    & $scp -P $sshPort @identityArguments $stagedApk $stagedManifest $scpTarget
    if ($LASTEXITCODE -ne 0) {
        throw 'SCP upload failed. The release manifest was not updated.'
    }

    $publisher = @'
import fcntl
import hashlib
import json
import os
import pathlib
import sys

directory = pathlib.Path(sys.argv[1])
stage_name = sys.argv[2]
staged_apk = directory / (stage_name + ".apk")
staged_manifest = directory / (stage_name + ".json")
latest = directory / "latest.json"


def sha256(path):
    digest = hashlib.sha256()
    with path.open("rb") as stream:
        for chunk in iter(lambda: stream.read(1024 * 1024), b""):
            digest.update(chunk)
    return digest.hexdigest()


def read_version(manifest):
    code = manifest.get("versionCode")
    if type(code) is not int or not 1 <= code <= 2147483647:
        raise ValueError("The release manifest has an invalid versionCode.")
    return code


try:
    with (directory / ".publish.lock").open("a") as lock:
        fcntl.flock(lock, fcntl.LOCK_EX)
        with staged_manifest.open(encoding="utf-8") as stream:
            manifest = json.load(stream)
        version_code = read_version(manifest)
        if latest.exists():
            with latest.open(encoding="utf-8-sig") as stream:
                published_version = read_version(json.load(stream))
            if published_version >= version_code:
                raise ValueError(
                    f"Version {version_code} must be greater than the published version {published_version}."
                )

        apk = directory / f"tameer-internal-v{version_code}.apk"
        expected_hash = manifest["sha256"]
        if sha256(staged_apk) != expected_hash:
            raise ValueError("Uploaded APK failed its SHA-256 check.")

        # Complete and flush both staged files before making them visible.
        for path in (staged_apk, staged_manifest):
            with path.open("rb") as stream:
                os.fchmod(stream.fileno(), 0o644)
                os.fsync(stream.fileno())

        directory_fd = os.open(str(directory), os.O_RDONLY | os.O_DIRECTORY)
        try:
            try:
                os.link(str(staged_apk), str(apk))
            except FileExistsError:
                if not apk.is_file() or apk.is_symlink() or sha256(apk) != expected_hash:
                    raise ValueError(f"{apk.name} already exists with different content.")
            os.fsync(directory_fd)
            os.replace(str(staged_manifest), str(latest))
            os.fsync(directory_fd)
        finally:
            os.close(directory_fd)
        print(f"Published Android version {version_code}.")
except (OSError, ValueError, TypeError, KeyError, AttributeError) as exc:
    sys.exit(f"Publish failed: {exc}")
finally:
    for path in (staged_apk, staged_manifest):
        try:
            path.unlink()
        except FileNotFoundError:
            pass
'@

    $publisher | & $ssh -T -p $sshPort @identityArguments $sshTarget "python3 - $remoteDirectory $stageName"
    if ($LASTEXITCODE -ne 0) {
        throw 'The server could not confirm publishing. Check the SSH output and current manifest before retrying.'
    }
    Write-Host "APK $apkUrl"
    Write-Host "Manifest $($baseUri.AbsoluteUri.TrimEnd('/'))/latest.json"
} finally {
    foreach ($path in @($stagedApk, $stagedManifest)) {
        if (Test-Path -LiteralPath $path) {
            Remove-Item -LiteralPath $path
        }
    }
    Remove-Item -LiteralPath $stageDirectory
}
