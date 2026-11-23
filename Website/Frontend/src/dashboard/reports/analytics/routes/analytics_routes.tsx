import { lazy, Suspense } from "react";
import BaseLoader from "@/core/components/ui/loaders/BaseLoader";

const PlatformAnalytics = lazy(() => import("../pages/PlatformAnalytics"));

export const analyticsRoutes = [
  {
    index: true,
    path: "analytics",
    element: (
      <Suspense fallback={<BaseLoader h="100vh" size="lg" />}>
        <PlatformAnalytics />
      </Suspense>
    ),
    permission: "analytics.view",
  },
];
