import RecordHistory from "@/dashboard/activityLog/components/RecordHistory";
import LoadErrorState from "@/core/components/ui/emptyStats/LoadErrorState";
import { Box, Button, HStack, VStack } from "@chakra-ui/react";
import SolidTopBar from "../../../core/components/layout/pages/SolidTopBar";
import { UserProfile } from "../components/UserProfile";
import { FiEdit } from "react-icons/fi";
import { LuShieldPlus, LuUserX, LuUserCheck } from "react-icons/lu";
import UserTicketsOverView from "../components/UserTicketsOverView";
import RecentActivity from "../components/RecentActivity";
import LoginInformation from "../components/LoginInformation";
import UnlockSignIn from "../components/UnlockSignIn";
import AssignmentInformation from "../components/AssignmentInformation";
import { useTranslation } from "react-i18next";
import { useNavigate, useParams } from "react-router";
import { useGetUser } from "../hooks/usersQueries";
import { useUpdateUserStatus } from "../hooks/usersMutations";
import { useIsSuperAdmin } from "@/dashboard/sites/hooks/archivedSites";
import { usePermissions } from "@/core/hooks/usePermissions";

export default function ViewUser() {
  const { checkPermission } = usePermissions();
  const isSuperAdmin = useIsSuperAdmin();
  const { t } = useTranslation("users");
  const navigate = useNavigate();
  const { id } = useParams<{ id: string }>();
  const { data: userData, isLoading, error } = useGetUser(Number(id));
  const { mutate: updateUser, isPending } = useUpdateUserStatus(Number(id));

  const user =
    (
      userData?.data as unknown as {
        data: import("../types/users.types").UsersType;
      }
    )?.data ?? userData?.data;

  const isActive = user?.status === 1;
  const handleDeactivate = () => {
    updateUser(2);
  };

  const handleActivate = () => {
    updateUser(1);
  };

  if (error && !userData) return <LoadErrorState error={error} onBack={() => navigate("/users")} />;

  return (
    <VStack>
      <SolidTopBar
        title={t("view_user.header.title")}
        description={t("view_user.header.description")}
      >
        <HStack flexWrap="wrap" gap="2">
          <UnlockSignIn userId={Number(id)} />
          {/* A super admin has every permission already. */}
          {isSuperAdmin && user && user.role !== "super_admin" && (
            <Button variant="outline" size="sm" onClick={() => navigate("permissions")}>
              <LuShieldPlus />
              {t("view_user.actions.extra_permissions")}
            </Button>
          )}
          {isActive
            ? checkPermission("users.suspend") && (
                <Button
                  colorPalette="red"
                  variant="outline"
                  size="sm"
                  onClick={handleDeactivate}
                  loading={isPending}
                >
                  <LuUserX />

                  {t("view_user.actions.deactivate")}
                </Button>
              )
            : checkPermission("users.activate") && (
                <Button
                  colorPalette="green"
                  variant="outline"
                  size="sm"
                  onClick={handleActivate}
                  loading={isPending}
                >
                  <LuUserCheck />

                  {t("view_user.actions.activate")}
                </Button>
              )}
          {checkPermission("users.edit") && (
            <Button
              onClick={() => navigate("edit_user")}
              size="sm"
              bg="brand.600"
              variant="solid"
            >
              <FiEdit />
              {t("view_user.actions.edit_user")}
            </Button>
          )}
        </HStack>
      </SolidTopBar>
      <Box w="full" maxW="6xl" p="5" spaceY="4">
        <UserProfile />
        <AssignmentInformation />
        <UserTicketsOverView />
        <RecentActivity />
        <LoginInformation userData={user}  isLoading={isLoading}/>
        <RecordHistory record="User" id={id} />
      </Box>
    </VStack>
  );
}
