import { lazy, Suspense } from "react";
import BaseLoader from "@/core/components/ui/loaders/BaseLoader";

const CentralCustomization = lazy(
  () => import("../pages/CentralCustomization"),
);

export const dashboardRoutes = [
  {
    index: true,
    path: "dashboard",
    element: (
      <Suspense fallback={<BaseLoader h="100vh" size="lg" />}>
        <CentralCustomization />
      </Suspense>
    ),
    permission: "dashboard.home.view",
  },
];
