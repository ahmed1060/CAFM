/// <reference types="vite/client" />

// Build settings the web app reads (P1-22, FE-07). Set per environment (deploy/README.md).
interface ImportMetaEnv {
  /** The API's origin, e.g. https://api.example.com. Empty: same origin as the web app. */
  readonly VITE_BASE_URL?: string;
  readonly VITE_LICENSE_KEY?: string;
  /** Reverb (websockets): the public app key and host. */
  readonly VITE_REVERB_APP_KEY?: string;
  readonly VITE_REVERB_HOST?: string;
}

interface ImportMeta {
  readonly env: ImportMetaEnv;
}
