import { Suspense } from "react";
import { lazyWithReload as lazy } from "@/core/routes/lazyWithReload";
import BaseLoader from "@/core/components/ui/loaders/BaseLoader";

const AssetDetails = lazy(() => import("../pages/AssetDetails"));
const Assets = lazy(() => import("../pages/Assets"));
const EditAsset = lazy(() => import("../pages/EditAsset"));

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
];
