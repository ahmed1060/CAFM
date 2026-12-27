# Tameer Internal Android updates

The company VM serves the update manifest and versioned APKs over its existing private HTTP site. Testers install the first updater-enabled APK manually. After that, **Update** downloads the signed APK and opens Android’s installation confirmation. The app checks the APK’s package name, version code, and signing certificate against the installed app before opening the installer.

## Set up the update path on the AlmaLinux VM

Sign in to `tameer@192.168.220.17` in your SSH terminal. Create the release directory and label it for Nginx. The publishing account owns the directory, so subsequent releases can be uploaded without `sudo`.

```bash
sudo install -d -o tameer -g nginx -m 2750 /var/www/tameer/mobile-updates
sudo semanage fcontext -a -t httpd_sys_content_t '/var/www/tameer/mobile-updates(/.*)?'
sudo restorecon -Rv /var/www/tameer/mobile-updates
```

If the exact SELinux rule already exists, use `semanage fcontext -m`. Use the company’s existing private network access to the VM. Keep the dedicated release directory outside document roots and other aliases so the publishing lock and staging files have no URL.

From Windows, copy the Nginx template to the VM home directory.

```powershell
scp .\tools\nginx-mobile-updates.conf.example tameer@192.168.220.17:/home/tameer/nginx-mobile-updates.conf.example
```

On the VM, install it as an include. In the existing port 80 server block for `192.168.220.17` in `/etc/nginx/conf.d/tameer-frontend.conf`, add `include /etc/nginx/tameer-mobile-updates.locations;` inside the `server` block and outside other `location` blocks. This adds the two update routes to the existing frontend virtual host.

```bash
sudo install -m 0644 /home/tameer/nginx-mobile-updates.conf.example /etc/nginx/tameer-mobile-updates.locations
sudo restorecon -v /etc/nginx/tameer-mobile-updates.locations
sudoedit /etc/nginx/conf.d/tameer-frontend.conf
sudo nginx -t && sudo systemctl reload nginx
```

The manifest returns `404` until the first release is published.

## Publish the prepared test build

Install `build/app/outputs/flutter-apk/Tameer-Internal.apk` on the test device first. It is version `1.1.3` with version code `11`. The prepared version `12` is under `tools/releases/`. With the VM configuration in place, run this from the Flutter project directory on Windows. The local publishing settings are already filled in for this workstation.

```powershell
.\tools\Publish-InternalAndroid.ps1 -ApkPath .\tools\releases\tameer-internal-v12.apk -ExpectedVersionCode 12 -ExpectedVersionName 1.1.4 -ReleaseNotes 'Verify internal updates'
```

Reopen version `11` on the company network to try the update.

## Build and publish from GitHub

**Actions → Mobile app - Android → Run workflow** builds the app and publishes it to the development server (`.github/workflows/mobile-android.yml`). Nothing is built or copied on a laptop.

- **Use workflow from**: the branch to build. The menu opens on `main`, so pick the branch each time. A branch made before the workflow was added has no copy of it, and GitHub says so: merge `v2` or `v7-industrial`, the one it came from, into it first.
- **publish** (ticked): the new version goes to the server, and the installed app asks for the update on its next start. Everyone with the app has to update to go on, so untick it to get the APK only.
- **Only the branch that is live on the development server is published.** The publish job reads the live release on the server and finds the branch it was deployed from, so after a deploy from `main`, `main` is the one that publishes. For any other branch the run gives the APK only and says why, and the same when it can't tell which branch is live.
- **notes**: what changed. The phones show it with the update.
- The APK is in the run's **Artifacts** for 14 days, published or not, with the branch in its name. An APK of another branch installs over the internal app on that phone and works with the same server. The next published version replaces it. The repository is public, so anyone signed in to GitHub can download it. It works on the company network only.
- **Versions** need no typing: run 1 is `1.2.1` with code `101`, run 2 is `1.2.2` with code `102`. They start above every version built by hand (`1.1.9` was code `17`).
- If only the publish job failed, fix the cause and choose **Re-run failed jobs**: it publishes the same APK. For anything else, start a new run.

### Set up once

1. **The signing key.** Phones accept an update only when it is signed with the key of the installed app. That is Android's debug key on the laptop that built it. In PowerShell on that laptop:

   ```powershell
   [Convert]::ToBase64String([IO.File]::ReadAllBytes("$env:USERPROFILE\.android\debug.keystore")) | Set-Clipboard
   ```

   In the repository: Settings → Secrets and variables → Actions → **Secrets** → New repository secret. Name `ANDROID_DEBUG_KEYSTORE`, and paste. Never put it anywhere else.
2. **Its fingerprint.** Copy the value of `ExpectedCertificateSha256` from `tools/publish-internal-android.local.psd1` on the same laptop. On the same page: **Variables** → New repository variable, `INTERNAL_APK_CERT_SHA256`. A build signed with another key then stops before it reaches a phone.
3. **Let the workflow publish.** The job runs on the development server as the `deploy` user, and the release folder belongs to `tameer`. On the server:

   ```bash
   sudo setfacl -m u:deploy:x /var/www/tameer
   sudo setfacl -m u:deploy:rwx /var/www/tameer/mobile-updates
   sudo -u deploy test -w /var/www/tameer/mobile-updates && echo ready
   ```

   `tameer` keeps its own access, so publishing from Windows still works.

## Build and publish by hand

Run from the Flutter project directory with the configured Flutter SDK. The internal flag selects the development API, internal installer, and current internal signing key. Flutter compiles the APK in release mode to reduce its size while keeping phone and emulator support. Give each release a higher Android version code than the one already published. After the first release from GitHub, that means above `100`, and the next GitHub run has to be higher again, so use this only when GitHub isn't available.

```powershell
flutter build apk --release --build-name=1.1.7 --build-number=15 --target-platform=android-arm,android-arm64,android-x64 --dart-define=TAMEER_INTERNAL_ANDROID=true --dart-define=TAMEER_INTERNAL_UPDATE_URL=http://192.168.220.17/mobile-updates/latest.json
```

Every update needs the same Android package name and signing certificate as the installed Tameer Internal build. A debug key generated on another workstation typically differs. Keep the signing key backed up and available to authorized release builders.

Copy `tools/publish-internal-android.example.psd1` to `tools/publish-internal-android.local.psd1`. Set `ExpectedCertificateSha256` to the certificate fingerprint reported by `apksigner verify --print-certs` for the previously installed internal APK. Enter local tool paths as needed. Use your regular SSH sign-in when prompted.

```powershell
Copy-Item .\tools\publish-internal-android.example.psd1 .\tools\publish-internal-android.local.psd1
.\tools\Publish-InternalAndroid.ps1 -ApkPath .\build\app\outputs\flutter-apk\app-release.apk -ExpectedVersionCode 15 -ExpectedVersionName 1.1.7 -ReleaseNotes 'Smaller Tameer Internal build' -ValidateOnly
.\tools\Publish-InternalAndroid.ps1 -ApkPath .\build\app\outputs\flutter-apk\app-release.apk -ExpectedVersionCode 15 -ExpectedVersionName 1.1.7 -ReleaseNotes 'Smaller Tameer Internal build'
```

The publisher verifies signing and APK metadata locally, uploads the APK and manifest through SSH, and switches `latest.json` after the versioned APK is ready. The VM needs Python 3 for the final step. Commit the updater code, publisher, Nginx template, and example config. Keep the generated APKs, manifest, local publishing settings, and signing files out of Git.

## Verify the first in-app update

1. Install version `11` manually on a test device with the previous internal build signed by the same key. It shares its package name with the Play Store app, so use a device dedicated to the internal build.
2. Build `1.1.4` with code `12` and the same manifest URL and signing key. Publish it by changing the script arguments to match version `12`.
3. Reopen version `11` on the company network. Tap **Update**. If Android asks to allow installs from Tameer Internal, enable the setting, return to the app, and retry. Confirm the installation and verify that version `12` opens with the same app data.

```powershell
curl.exe --fail --show-error --include http://192.168.220.17/mobile-updates/latest.json
curl.exe --fail --show-error --head http://192.168.220.17/mobile-updates/tameer-internal-v12.apk
```
