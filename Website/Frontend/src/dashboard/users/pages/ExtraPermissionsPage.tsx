import { Button, Container, HStack, Text, VStack } from "@chakra-ui/react";
import { LuArrowLeft } from "react-icons/lu";
import { useTranslation } from "react-i18next";
import { useNavigate, useParams } from "react-router";
import TopBar from "@/core/components/layout/pages/Topbar";
import BaseCard from "@/core/components/ui/cards/BaseCard";
import LoadErrorState from "@/core/components/ui/emptyStats/LoadErrorState";
import BaseLoader from "@/core/components/ui/loaders/BaseLoader";
import { useRoleLabel } from "@/core/hooks/useRoleLabel";
import RecordHistory from "@/dashboard/activityLog/components/RecordHistory";
import { useGetPermissions } from "@/dashboard/roles/hooks/rolesQueries";
import { AssignPermissionsPanel } from "@/dashboard/roles/pages/AssignRolePermissionsPage";
import type { Permission } from "@/dashboard/roles/types/roles.types";
import { useIsSuperAdmin } from "@/dashboard/sites/hooks/archivedSites";
import { useSaveExtraPermissions } from "../hooks/usersMutations";
import { useExtraPermissions } from "../hooks/usersQueries";

/** What one person may do on top of their role (step 5.4): the super admin only, as on the server. */
export default function ExtraPermissionsPage() {
  const { t } = useTranslation("roles");
  const { id = "" } = useParams<{ id: string }>();
  const navigate = useNavigate();
  const roleLabel = useRoleLabel();
  const isSuperAdmin = useIsSuperAdmin();
  const { data, error, dataUpdatedAt } = useExtraPermissions(id, isSuperAdmin);
  const { data: catalogue } = useGetPermissions();
  const { mutate: save, isPending } = useSaveExtraPermissions(id);

  const rights = data?.data?.data;
  const all = (catalogue?.data as unknown as { data?: Permission[] } | undefined)?.data;
  const toUser = () => navigate(`/users/${id}`);

  if (error && !rights) return <LoadErrorState error={error} onBack={toUser} />;

  return (
    <Container maxW="container.xl" py={{ base: 4, md: 8 }}>
      <VStack gap={6} align="stretch">
        <Button variant="ghost" size="sm" alignSelf="flex-start" color="fg.muted" onClick={toUser}>
          <HStack gap={1}>
            <LuArrowLeft className="rtl-flip" />
            <Text as="span">{t("user.back")}</Text>
          </HStack>
        </Button>
        {!isSuperAdmin ? (
          <BaseCard>
            <Text color="fg.muted">{t("user.not_allowed")}</Text>
          </BaseCard>
        ) : !rights || !all ? (
          <BaseLoader minH="280px" w="full" />
        ) : (
          <>
            <TopBar
              title={t("user.title", { name: rights.full_name })}
              description={t("user.description", { role: roleLabel(rights.role) })}
              props={{ flexDirection: { base: "column", md: "row" } }}
            />
            <Text fontSize="sm" color="fg.muted">
              {t("user.note")}
            </Text>
            <AssignPermissionsPanel
              key={dataUpdatedAt}
              allPermissions={all}
              initialNames={rights.extra_permissions}
              ofRole={rights.role_permissions}
              askReason
              canSync
              onSave={(names, reason) => save({ names, reason })}
              isSaving={isPending}
              onCancel={toUser}
            />
            <RecordHistory record="User" id={id} />
          </>
        )}
      </VStack>
    </Container>
  );
}
