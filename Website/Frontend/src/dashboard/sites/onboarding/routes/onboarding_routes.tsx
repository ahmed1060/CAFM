import { Suspense } from "react";
import { lazyWithReload as lazy } from "@/core/routes/lazyWithReload";
import BaseLoader from "@/core/components/ui/loaders/BaseLoader";

const OnboardingPage = lazy(() => import("../pages/OnboardingPage"));

export const onboardingRoutes = [
  {
    path: ":id/onboarding",
    element: (
      <Suspense fallback={<BaseLoader h="100vh" size="lg" />}>
        <OnboardingPage />
      </Suspense>
    ),
    permission: "onboarding",
  },
];
