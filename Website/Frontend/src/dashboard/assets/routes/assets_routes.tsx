import { Suspense } from "react";
import { lazyWithReload as lazy } from "@/core/routes/lazyWithReload";
import BaseLoader from "@/core/components/ui/loaders/BaseLoader";

const AssetDetails = lazy(() => import("../pages/AssetDetails"));
const Assets = lazy(() => import("../pages/Assets"));
const EditAsset = lazy(() => import("../pages/EditAsset"));
const LineDashboard = lazy(() => import("../industrial/LineDashboard"));
const PartsCatalogPage = lazy(() => import("@/dashboard/spareParts/PartsCatalogPage"));
const WarehousePage = lazy(() => import("@/dashboard/spareParts/WarehousePage"));

export const assetsRoutes = [
  {
    path: "assets",
    children: [
      {
        index: true,
        element: (
          <Suspense fallback={<BaseLoader h="100vh" size="lg" />}>
            <Assets />
          </Suspense>
        ),
        permission: "assets.view_list",
      },
      {
        path: ":id",
        children: [
          {
            index: true,
            element: (
              <Suspense fallback={<BaseLoader h="100vh" size="lg" />}>
                <AssetDetails />
              </Suspense>
            ),
            permission: "assets.view_details",
          },
          {
            path: "edit",
            element: (
              <Suspense fallback={<BaseLoader h="100vh" size="lg" />}>
                <EditAsset />
              </Suspense>
            ),
            permission: "assets.edit",
          },
        ],
      },
    ],
  },
  // V7 / CAFM Industrial (S5): a production line at a glance, and its readings round
  {
    path: "production-lines/:id",
    element: (
      <Suspense fallback={<BaseLoader h="100vh" size="lg" />}>
        <LineDashboard />
      </Suspense>
    ),
    permission: "assets.view_list",
  },
  // V7 parts catalog: the company's spare parts, stock per site and suppliers
  {
    path: "parts-catalog",
    element: (
      <Suspense fallback={<BaseLoader h="100vh" size="lg" />}>
        <PartsCatalogPage />
      </Suspense>
    ),
    permission: "spare_parts.manage",
  },
  // V7 warehouse: a site's stock, and the parts to hand out or take back
  {
    path: "warehouse",
    element: (
      <Suspense fallback={<BaseLoader h="100vh" size="lg" />}>
        <WarehousePage />
      </Suspense>
    ),
    permission: "warehouse.view",
  },
];
