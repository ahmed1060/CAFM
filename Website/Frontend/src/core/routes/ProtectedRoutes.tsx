import { matchRoutes, Navigate, Outlet, useLocation } from "react-router";
import { useAuth } from "@/dashboard/auth/context/AuthProvider";
import { Center, Spinner } from "@chakra-ui/react";
import { useImportStatus } from "../hooks/useImportStatus";
import { useUserNotification } from "../hooks/useUserNotification";

const ProtectedRoute = ({ routes }: { routes: any[] }) => {
  const location = useLocation();

  const {
    permissions,
    isAuthenticated,
    isLoading,
    two_factor_required,
    two_factor_verified,
  } = useAuth();

    const shouldVerify2FA = two_factor_required && !two_factor_verified;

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


if (!isAuthenticated) {
  return <Navigate to="/login" replace />;
}

if (shouldVerify2FA && location.pathname !== "/verify-2fa") {
  return <Navigate to="/verify-2fa" replace />;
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
