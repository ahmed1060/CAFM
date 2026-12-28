import { matchRoutes, Navigate, Outlet, useLocation } from "react-router";
import { useAuth } from "@/dashboard/auth/context/AuthProvider";
import { Center, Spinner } from "@chakra-ui/react";
import { getPendingToken } from "@/dashboard/auth/pendingToken";
import { useImportStatus } from "../hooks/useImportStatus";
import { isServerUnavailable } from "../utils/loadError";
import ServerUnavailable from "./ServerUnavailable";
import { useUserNotification } from "../hooks/useUserNotification";

const ProtectedRoute = ({ routes }: { routes: any[] }) => {
  const location = useLocation();

  const { permissions, isAuthenticated, isLoading, userError } = useAuth();

  const { importStatusModal } = useImportStatus();
  useUserNotification();
  const matchedRoutes = matchRoutes(routes, location);
  const currentRoute = matchedRoutes?.[matchedRoutes.length - 1]?.route;
  const routePermission = currentRoute?.permission;
  if (!matchedRoutes) return <Navigate to="/404" replace />;

  if (isLoading) {
    return (
      <Center h="100vh">
        <Spinner size="xl" />
      </Center>
    );
  }


  // The server is down or being updated: the user is still signed in, so not the sign-in page.
  if (!isAuthenticated && isServerUnavailable(userError)) {
    return <ServerUnavailable error={userError} />;
  }

  if (!isAuthenticated) {
    return <Navigate to={getPendingToken() ? "/verify-2fa" : "/login"} replace />;
  }

  if (routePermission && !permissions?.includes(routePermission)) {
    return <Navigate to="/404" replace />;
  }

  return (
    <>
      {importStatusModal}
      <Outlet />
    </>
  );
};

export default ProtectedRoute;
