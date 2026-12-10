package com.tameer.client

import android.content.ActivityNotFoundException
import android.content.Intent
import android.content.pm.PackageInfo
import android.content.pm.PackageManager
import android.content.pm.Signature
import android.net.Uri
import android.os.Build
import android.os.SystemClock
import android.provider.Settings
import android.util.Log
import androidx.core.content.FileProvider
import io.flutter.embedding.android.FlutterActivity
import io.flutter.embedding.engine.FlutterEngine
import io.flutter.plugin.common.MethodChannel
import java.io.File
import java.net.HttpURLConnection
import java.net.URI
import java.security.MessageDigest

class MainActivity : FlutterActivity() {
    private var updateInProgress = false

    override fun configureFlutterEngine(flutterEngine: FlutterEngine) {
        super.configureFlutterEngine(flutterEngine)
        @Suppress("DEPRECATION")
        val info = packageManager.getApplicationInfo(packageName, PackageManager.GET_META_DATA)
        if (info.metaData?.getBoolean("com.tameer.client.INTERNAL_BUILD") != true) return

        MethodChannel(flutterEngine.dartExecutor.binaryMessenger, UPDATE_CHANNEL)
            .setMethodCallHandler { call, result ->
                if (call.method == "installApk") {
                    installUpdate(call.arguments, result)
                } else {
                    result.notImplemented()
                }
            }
    }

    private fun installUpdate(arguments: Any?, result: MethodChannel.Result) {
        val options = arguments as? Map<*, *>
        val url = allowedUpdateUrl(options?.get("url") as? String)
        val versionCode = when (val value = options?.get("versionCode")) {
            is Int -> value.toLong()
            is Long -> value
            else -> null
        }
        val digest = options?.get("sha256")
        if (url == null || versionCode == null || versionCode <= 0 ||
            (digest != null && (digest !is String || !SHA256_HEX.matches(digest))) ||
            updateInProgress
        ) {
            result.success(false)
            return
        }

        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O &&
            !packageManager.canRequestPackageInstalls()
        ) {
            try {
                startActivity(
                    Intent(Settings.ACTION_MANAGE_UNKNOWN_APP_SOURCES, Uri.parse("package:$packageName"))
                )
                result.error(
                    "install_permission_required",
                    "Allow Tameer Internal to install apps, then return and tap Update again.",
                    null
                )
            } catch (_: ActivityNotFoundException) {
                result.success(false)
            } catch (_: SecurityException) {
                result.success(false)
            }
            return
        }

        updateInProgress = true
        Thread({
            val apk = try {
                downloadVerifiedUpdate(url, versionCode, digest as? String)
            } catch (error: Exception) {
                Log.w(TAG, "Internal update download or verification failed", error)
                null
            }
            runOnUiThread {
                updateInProgress = false
                val launched = apk != null && !isFinishing && !isDestroyed && launchInstaller(apk)
                if (!launched) apk?.delete()
                result.success(launched)
            }
        }, "tameer-internal-update").start()
    }

    private fun allowedUpdateUrl(rawUrl: String?): URI? {
        if (rawUrl.isNullOrBlank()) return null
        val uri = try {
            URI(rawUrl)
        } catch (_: java.net.URISyntaxException) {
            return null
        }
        if (uri.host.isNullOrEmpty() || uri.rawUserInfo != null ||
            uri.rawQuery != null || uri.rawFragment != null ||
            uri.path?.endsWith(".apk") != true
        ) return null

        return when (uri.scheme) {
            "https" -> uri
            "http" -> uri.takeIf {
                it.host == DEVELOPMENT_HOST && (it.port == -1 || it.port == 80)
            }
            else -> null
        }
    }

    private fun downloadVerifiedUpdate(url: URI, versionCode: Long, expectedSha256: String?): File? {
        val connection = url.toURL().openConnection() as HttpURLConnection
        connection.instanceFollowRedirects = false
        connection.connectTimeout = 10_000
        connection.readTimeout = 15_000
        connection.useCaches = false
        connection.setRequestProperty("Accept-Encoding", "identity")

        var downloaded: File? = null
        var verified = false
        try {
            val startedAt = SystemClock.elapsedRealtime()
            if (connection.responseCode != HttpURLConnection.HTTP_OK) return null
            val advertisedSize = connection.contentLengthLong
            if (advertisedSize == 0L || advertisedSize > MAX_APK_BYTES) return null

            val directory = File(cacheDir, UPDATE_CACHE_DIRECTORY)
            if (!directory.isDirectory && !directory.mkdirs()) return null
            val expiry = System.currentTimeMillis() - 24 * 60 * 60 * 1000L
            directory.listFiles()?.forEach { it ->
                if (it.isFile && it.name.startsWith("update-") && it.extension == "apk" &&
                    it.lastModified() < expiry
                ) it.delete()
            }

            val apk = File.createTempFile("update-", ".apk", directory)
            downloaded = apk
            val sha256 = expectedSha256?.let { MessageDigest.getInstance("SHA-256") }
            var bytes = 0L
            val buffer = ByteArray(64 * 1024)
            connection.inputStream.use { source ->
                apk.outputStream().buffered().use { sink ->
                    while (true) {
                        val count = source.read(buffer)
                        if (count < 0) break
                        bytes += count
                        if (bytes > MAX_APK_BYTES ||
                            SystemClock.elapsedRealtime() - startedAt > MAX_DOWNLOAD_MILLIS
                        ) return null
                        sha256?.update(buffer, 0, count)
                        sink.write(buffer, 0, count)
                    }
                }
            }
            if (bytes == 0L || (advertisedSize >= 0 && bytes != advertisedSize) ||
                SystemClock.elapsedRealtime() - startedAt > MAX_DOWNLOAD_MILLIS
            ) return null

            if (expectedSha256 != null) {
                val actual = checkNotNull(sha256).digest().joinToString("") { "%02x".format(it) }
                if (!actual.equals(expectedSha256, ignoreCase = true)) return null
            }

            if (!apk.setReadOnly() || !matchesInstalledApp(apk, versionCode)) return null
            verified = true
            return apk
        } finally {
            connection.disconnect()
            if (!verified) downloaded?.delete()
        }
    }

    @Suppress("DEPRECATION")
    private fun matchesInstalledApp(apk: File, versionCode: Long): Boolean {
        val flags = if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.P) {
            PackageManager.GET_SIGNING_CERTIFICATES
        } else {
            PackageManager.GET_SIGNATURES
        }
        val installed = packageManager.getPackageInfo(packageName, flags)
        val update = packageManager.getPackageArchiveInfo(apk.absolutePath, flags) ?: return false
        val installedSigners = signers(installed)
        return update.packageName == packageName &&
            packageVersion(update) == versionCode &&
            versionCode > packageVersion(installed) &&
            installedSigners.isNotEmpty() &&
            signers(update) == installedSigners
    }

    @Suppress("DEPRECATION")
    private fun packageVersion(info: PackageInfo): Long =
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.P) info.longVersionCode
        else info.versionCode.toLong()

    @Suppress("DEPRECATION")
    private fun signers(info: PackageInfo): Set<Signature> =
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.P) {
            info.signingInfo?.apkContentsSigners?.toSet().orEmpty()
        } else {
            info.signatures?.toSet().orEmpty()
        }

    private fun launchInstaller(apk: File): Boolean {
        return try {
            val uri = FileProvider.getUriForFile(this, "$packageName.internal_updates", apk)
            val intent = Intent(Intent.ACTION_VIEW)
                .setDataAndType(uri, "application/vnd.android.package-archive")
                .addFlags(Intent.FLAG_GRANT_READ_URI_PERMISSION)
            startActivity(intent)
            true
        } catch (_: ActivityNotFoundException) {
            false
        } catch (_: IllegalArgumentException) {
            false
        } catch (_: SecurityException) {
            false
        }
    }

    private companion object {
        const val TAG = "TameerInternalUpdate"
        const val UPDATE_CHANNEL = "com.tameer.client/internal_update"
        const val DEVELOPMENT_HOST = "192.168.220.17"
        const val UPDATE_CACHE_DIRECTORY = "internal-updates"
        const val MAX_APK_BYTES = 300L * 1024 * 1024
        const val MAX_DOWNLOAD_MILLIS = 180_000L
        val SHA256_HEX = Regex("[0-9a-fA-F]{64}")
    }
}

class InternalUpdateFileProvider : FileProvider()
