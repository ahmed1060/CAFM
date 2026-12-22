import { Navigate, Outlet, useLocation } from "react-router";
import { useAuth } from "@/dashboard/auth/context/AuthProvider";
import { getPendingToken } from "@/dashboard/auth/pendingToken";
import { Center, Spinner } from "@chakra-ui/react";

const PublicRoute = () => {
  const { isAuthenticated, isLoading } = useAuth();
  const { pathname } = useLocation();
  const isVerifying = pathname === "/verify-2fa";

  if (isLoading) {
    return (
      <Center h="100vh">
        <Spinner size="xl" />
      </Center>
    );
  }

  if (isAuthenticated) return <Navigate to="/" replace />;
  if (getPendingToken()) {
    return isVerifying ? <Outlet /> : <Navigate to="/verify-2fa" replace />;
  }

  return isVerifying ? <Navigate to="/login" replace /> : <Outlet />;
};

export default PublicRoute;
