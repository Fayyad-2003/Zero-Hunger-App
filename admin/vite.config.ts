import react from "@vitejs/plugin-react";
import { defineConfig, loadEnv } from "vite";

export default defineConfig(({ mode }) => {
  const { LARAVEL_PROXY_TARGET } = loadEnv(mode, process.cwd(), "LARAVEL_");

  return {
    plugins: [react()],
    server: {
      host: "127.0.0.1",
      port: 5173,
      strictPort: true,
      proxy: {
        "/api/v1/admin": LARAVEL_PROXY_TARGET || "http://127.0.0.1:8001",
      },
    },
    preview: { host: "127.0.0.1", port: 4173, strictPort: true },
  };
});
