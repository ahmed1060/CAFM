import { Suspense } from "react";
import { lazyWithReload as lazy } from "@/core/routes/lazyWithReload";
import BaseLoader from "@/core/components/ui/loaders/BaseLoader";

const WorkPermit = lazy(() => import("../pages/WorkPermit"));
const AddWorkPermit = lazy(() => import("../pages/AddWorkPermit"));
const Incidents = lazy(() => import("../pages/Incidents"));
const ReportIncident = lazy(() => import("../pages/ReportIncident"));
const WorkPermitDetails = lazy(() => import("../pages/WorkPermitDetails"));
const EditWorkPermit = lazy(() => import("../pages/EditWorkPermit"));
const EditIncident = lazy(() => import("../pages/EditIncident"));
const IncidentDetails = lazy(() => import("../pages/IncidentDetails"));

export const safetyRoutes = [
  {
    path: "safety",
    children: [
      {
        index: true,
        element: (
          <Suspense fallback={<BaseLoader h="100vh" size="lg" />}>
            <WorkPermit />
          </Suspense>
        ),
        permission: "work_permits.view_list",
      },
      {
        path: "work-permits/create",
        element: (
          <Suspense fallback={<BaseLoader h="100vh" size="lg" />}>
            <AddWorkPermit />
          </Suspense>
        ),
        permission: "work_permits.create",
      },
      {
        path: "work-permits/edit/:id",
        element: (
          <Suspense fallback={<BaseLoader h="100vh" size="lg" />}>
            <EditWorkPermit />
          </Suspense>
        ),
        permission: "work_permits.edit",
      },
      {
        path: "work-permits/:id",
        element: (
          <Suspense fallback={<BaseLoader h="100vh" size="lg" />}>
            <WorkPermitDetails />
          </Suspense>
        ),
        permission: "work_permits.view_details",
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
        path: "incidents/report",
        element: (
          <Suspense fallback={<BaseLoader h="100vh" size="lg" />}>
            <ReportIncident />
          </Suspense>
        ),
        permission: "incidents.create",
      },
      {
        path: "incidents/edit/:id",
        element: (
          <Suspense fallback={<BaseLoader h="100vh" size="lg" />}>
            <EditIncident />
          </Suspense>
        ),
        permission: "incidents.edit",
      },
      {
        path: "incidents/:id",
        element: (
          <Suspense fallback={<BaseLoader h="100vh" size="lg" />}>
            <IncidentDetails />
          </Suspense>
        ),
        permission: "incidents.view_details",
      },
    ],
  },
];
