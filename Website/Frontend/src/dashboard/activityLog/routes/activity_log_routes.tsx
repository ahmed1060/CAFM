import { Suspense } from "react";
import { lazyWithReload as lazy } from "@/core/routes/lazyWithReload";
import BaseLoader from "@/core/components/ui/loaders/BaseLoader";

const ActivityLogPage = lazy(() => import("../pages/ActivityLogPage"));

export const activityLogRoutes = [
  {
    path: "activity-log",
    permission: "view system logs",
    element: (
      <Suspense fallback={<BaseLoader h="100vh" size="lg" />}>
        <ActivityLogPage />
      </Suspense>
    ),
  },
];
