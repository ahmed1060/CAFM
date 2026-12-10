@{
    SshHost = '192.168.220.17'
    SshUser = 'tameer'
    SshPort = 22
    SshIdentityFile = ''

    RemoteDirectory = '/var/www/tameer/mobile-updates'
    BaseUri = 'http://192.168.220.17/mobile-updates/'

    # Pin the fingerprint for the signing key used by installed internal APKs.
    ExpectedCertificateSha256 = ''

    # Leave blank to detect the local Android SDK, Build-Tools, and Java.
    AndroidSdkRoot = ''
    BuildToolsVersion = ''
    JavaHome = ''
}
