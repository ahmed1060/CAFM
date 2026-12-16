import { Suspense } from "react";
import { lazyWithReload as lazy } from "@/core/routes/lazyWithReload";
import BaseLoader from "@/core/components/ui/loaders/BaseLoader";

const Assets = lazy(() => import("@/dashboard/assets/pages/Assets"));
const Sites = lazy(() => import("../pages/Sites"));
const SiteDetails = lazy(() => import("../pages/siteDetails/SiteDetails"));
const UsersPage = lazy(() => import("@/dashboard/users/pages/UsersPage"));
const OpenPPMS = lazy(() => import("@/dashboard/ppms/pages/OpenPPMS"));
const WorkPermit = lazy(() => import("@/dashboard/safety/pages/WorkPermit"));
const PPMs = lazy(() => import("@/dashboard/ppms/pages/PPMPlans"));
const Incidents = lazy(() => import("@/dashboard/safety/pages/Incidents"));
const Checklist = lazy(() => import("@/dashboard/ppms/pages/PPMChecklist"));
const Overview = lazy(() => import("../pages/siteDetails/Overview"));
const SiteSettings = lazy(() => import("../pages/siteDetails/SiteSettings"));
const SLAPage = lazy(() => import("../pages/siteDetails/SLAPage"));
const EditSite = lazy(() => import("../pages/EditSite"));
import { onboardingRoutes } from "../onboarding/routes/onboarding_routes";
const Buildings_Floors = lazy(() => import("../pages/Buildings_Floors"));
const ArchivedSites = lazy(() => import("../pages/ArchivedSites"));

export const sitesRoutes = [
  {
    path: "sites",
    children: [
      ...onboardingRoutes,
      {
        // Deleted (archived) sites, super admin only (P1-27); the page checks the role too.
        path: "archived",
        element: (
          <Suspense fallback={<BaseLoader h="100vh" size="lg" />}>
            <ArchivedSites />
          </Suspense>
        ),
        permission: "sites.delete",
      },
      {
        path: ":id/edit",
        element: (
          <Suspense fallback={<BaseLoader h="100vh" size="lg" />}>
            <EditSite />
          </Suspense>
        ),
        permission: "companies.configure_settings",
      },
      {
        index: true,
        element: (
          <Suspense fallback={<BaseLoader h="100vh" size="lg" />}>
            <Sites />
          </Suspense>
        ),
        permission: "companies.view_details",
      },
      {
        path: ":id",
        element: (
          <Suspense fallback={<BaseLoader h="100vh" size="lg" />}>
            <SiteDetails />
          </Suspense>
        ),
        permission: "companies.view_list",
        children: [
          {
            index: true,
            element: (
              <Suspense fallback={<BaseLoader h="100vh" size="lg" />}>
                <Overview />
              </Suspense>
            ),
            permission: "companies.view_list",
          },
          {
            path: "assets",
            element: (
              <Suspense fallback={<BaseLoader h="100vh" size="lg" />}>
                <Assets />
              </Suspense>
            ),
            permission: "assets.view_list",
          },
          {
            path: "buildings-floors",
            element: (
              <Suspense fallback={<BaseLoader h="100vh" size="lg" />}>
                <Buildings_Floors />
              </Suspense>
            ),
            permission: "sites.view_list",
          },
          {
            path: "personal",
            element: (
              <Suspense fallback={<BaseLoader h="100vh" size="lg" />}>
                <UsersPage />
              </Suspense>
            ),
            permission: "users.view_list",
          },
          {
            path: "open-ppms",
            element: (
              <Suspense fallback={<BaseLoader h="100vh" size="lg" />}>
                <OpenPPMS />
              </Suspense>
            ),
            permission: "work_orders.view",
          },
          {
            path: "ppm-plans",
            element: (
              <Suspense fallback={<BaseLoader h="100vh" size="lg" />}>
                <PPMs />
              </Suspense>
            ),
            permission: "ppm.view_list",
          },
          {
            path: "ppm-checklist",
            element: (
              <Suspense fallback={<BaseLoader h="100vh" size="lg" />}>
                <Checklist />
              </Suspense>
            ),
            permission: "ppm.view_list",
          },
          {
            path: "safety",
            element: (
              <Suspense fallback={<BaseLoader h="100vh" size="lg" />}>
                <WorkPermit />
              </Suspense>
            ),
            permission: "work_permits.view_list",
          },
          {
            path: "incidents",
            element: (
              <Suspense fallback={<BaseLoader h="100vh" size="lg" />}>
                <Incidents />
              </Suspense>
            ),
            permission: "incidents.view_list",
          },
          {
            path: "settings",
            element: (
              <Suspense fallback={<BaseLoader h="100vh" size="lg" />}>
                <SiteSettings />
              </Suspense>
            ),
            permission: "companies.configure_settings",
          },
          {
            path: "sla",
            element: (
              <Suspense fallback={<BaseLoader h="100vh" size="lg" />}>
                <SLAPage />
              </Suspense>
            ),
            permission: "settings.view",
          },
        ],
      },
    ],
  },
];
