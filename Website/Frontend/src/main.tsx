import "./core/lib/i18n.ts";
import { StrictMode } from "react";
import { createRoot } from "react-dom/client";
import { Provider as ChakraProvider } from "./core/components/ui/provider.tsx";
import { Provider } from "react-redux";
import { store } from "./core/store/store.ts";
import { RouterProvider } from "react-router";
import router from "./core/routes/index.tsx";
import { QueryClient, QueryClientProvider } from "@tanstack/react-query";
import { AuthProvider } from "./dashboard/auth/context/AuthProvider.tsx";
import "./index.css";
import { LightMode } from "./core/components/ui/color-mode.tsx";
import { ReactQueryDevtools } from "@tanstack/react-query-devtools";
declare global {
  interface Window {
    __TANSTACK_QUERY_CLIENT__:
      | import("@tanstack/react-query").QueryClient
      | undefined;
  }
}

const queryClient = new QueryClient({
  defaultOptions: {
    queries: {
      retry: 1,
      staleTime: 1000 * 60 * 2,
      gcTime: 1000 * 60 * 15,
      refetchOnWindowFocus: false,
      refetchOnReconnect: true,
    },
    mutations: {
      retry: 0,
    },
  },
});

// P1-14 (FE-13): the browser devtools extension reads this global. Only set it in
// development, so a production page doesn't hand every cached record to other scripts.
if (import.meta.env.DEV) {
  window.__TANSTACK_QUERY_CLIENT__ = queryClient;
}

createRoot(document.getElementById("root")!).render(
  <StrictMode>
    <Provider store={store}>
      <QueryClientProvider client={queryClient}>
        <AuthProvider>
          <ChakraProvider>
            <LightMode>
              <RouterProvider router={router} />
            </LightMode>
          </ChakraProvider>
        </AuthProvider>
        <ReactQueryDevtools initialIsOpen={false} />
      </QueryClientProvider>
    </Provider>
  </StrictMode>,
);
