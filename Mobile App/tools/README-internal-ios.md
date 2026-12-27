# Tameer Internal on an iPhone

For testing on the development server until the company has its own Apple Developer account. The app was registered under the vendor's account, so this build isn't signed.

## Build

**Actions → Mobile app - iOS → Run workflow** builds the app (`.github/workflows/mobile-ios.yml`). Pick the branch to build in **Use workflow from**: the menu opens on `main`. A branch made before the workflow was added has no copy of it: merge `v2` or `v7-industrial`, the one it came from, into it first. The file, `tameer-internal-ios-v<code>-<branch>-unsigned.ipa`, is in the run's **Artifacts** for 14 days. The build stops if it points to the live server.

## Install

An iPhone doesn't install an unsigned file. On a computer, with the iPhone connected by cable:

1. Unzip the artifact and open the `.ipa` in a sideloading tool such as [Sideloadly](https://sideloadly.io).
2. Sign in there with a free Apple ID and install. The bundle ID `com.tameer.client` belongs to the vendor's account, so the tool has to use another one. Sideloadly sets a unique one by itself. Keep the same Apple ID and bundle ID each time, so that a new build installs over the old one.
3. On the iPhone, turn on Settings → Privacy & Security → **Developer Mode**, and trust the Apple ID in Settings → General → VPN & Device Management.
4. Open the app on the company network. If iOS asks to let it find devices on the local network, allow it.

## Limits of a free Apple ID

- The app stops opening after **7 days**. Install it again the same way.
- No push notifications: they need a paid account.
- The app doesn't offer updates by itself. That works on Android only.

## TestFlight, later

It needs the company's paid Apple Developer account, a bundle ID and an app record under it, a distribution certificate and profile, and an App Store Connect API key, added as repository secrets. If the bundle ID changes, the iOS app has to be added to the Firebase project again for push. This workflow then gets a signing step and an upload step.
