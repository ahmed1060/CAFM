import TopBar from "@/core/components/layout/pages/Topbar";
import BaseTable, { type ColumnProps } from "@/core/components/ui/tables/BaseTable";
import BaseConfirm from "@/core/components/ui/dialogs/BaseConfirm";
import { Button, Container, HStack, Text, VStack } from "@chakra-ui/react";
import { useState } from "react";
import { useTranslation } from "react-i18next";
import { LuArchiveRestore, LuTrash2 } from "react-icons/lu";
import { localizedName } from "@/dashboard/requests/hooks/departmentOptionsQuery";
import {
  type ArchivedSite,
  useArchivedSites,
  useDeleteArchivedSite,
  useIsSuperAdmin,
  useRestoreSite,
} from "../hooks/archivedSites";

/** Sites that were deleted (archived), for the super admin: restore or delete for good (P1-27). */
export default function ArchivedSites() {
  const { t, i18n } = useTranslation("sites");
  const isSuperAdmin = useIsSuperAdmin();
  const [params, setParams] = useState({ page: 1, per_page: 10, search: "" });
  const { data, isFetching, isError, refetch } = useArchivedSites(params, isSuperAdmin);
  const { mutate: restore, isPending: isRestoring } = useRestoreSite();
  const { mutate: remove, isPending: isRemoving } = useDeleteArchivedSite();
  const [pending, setPending] = useState<{ site: ArchivedSite; action: "restore" | "delete" } | null>(null);

  const sites = data?.data?.data ?? [];
  const total = data?.data?.meta?.total ?? sites.length;

  const columns: ColumnProps<ArchivedSite>[] = [
    {
      id: "name",
      name: t("table.name", { defaultValue: "Site" }),
      render: (site) => (
        <VStack align="start" gap={0}>
          <Text fontWeight="semibold">{localizedName(site.name as never, i18n.language)}</Text>
          {site.site_code && (
            <Text fontSize="xs" color="gray.500">
              #{site.site_code}
            </Text>
          )}
        </VStack>
      ),
    },
    {
      id: "archived_at",
      name: t("archive.archived_at"),
      render: (site) => <Text>{site.archived_at ? site.archived_at.slice(0, 10) : "- - -"}</Text>,
    },
    {
      id: "archived_by",
      name: t("archive.archived_by"),
      render: (site) => <Text>{site.archived_by?.name || site.archived_by?.full_name || "- - -"}</Text>,
    },
    {
      id: "actions",
      name: t("table.actions", { defaultValue: "Actions" }),
      render: (site) => (
        <HStack justify="center">
          <Button size="sm" variant="outline" colorPalette="blue" onClick={() => setPending({ site, action: "restore" })}>
            <LuArchiveRestore /> {t("archive.restore")}
          </Button>
          <Button size="sm" variant="outline" colorPalette="red" onClick={() => setPending({ site, action: "delete" })}>
            <LuTrash2 /> {t("archive.delete_forever")}
          </Button>
        </HStack>
      ),
    },
  ];

  const confirm = () => {
    if (!pending) return;
    const run = pending.action === "restore" ? restore : remove;
    run(pending.site.id, { onSettled: () => setPending(null) });
  };

  return (
    <Container fluid>
      <VStack alignItems="stretch" gap={6}>
        <TopBar title={t("archive.title")} description={t("archive.description")} />
        {isSuperAdmin ? (
          <BaseTable
            isLoading={isFetching}
            isError={isError}
            onRetry={() => refetch()}
            columns={columns as never}
            items={sites}
            length={total}
            pageSize={params.per_page}
            page={params.page}
            onSearch={(search) => setParams((p) => ({ ...p, search, page: 1 }))}
            onPageChange={(page) => setParams((p) => ({ ...p, page }))}
            onChangePageSize={(value) => setParams((p) => ({ ...p, per_page: Number(value), page: 1 }))}
          />
        ) : (
          <Text color="gray.500">{t("archive.super_admin_only")}</Text>
        )}
      </VStack>
      {pending && (
        <BaseConfirm
          open
          onOpenChange={(open) => !open && setPending(null)}
          onConfirm={confirm}
          isPending={isRestoring || isRemoving}
          colorPalette={pending.action === "restore" ? "blue" : "red"}
          title={pending.action === "restore" ? t("archive.restore_title") : t("archive.delete_title")}
          description={
            pending.action === "restore" ? t("archive.restore_description") : t("archive.delete_description")
          }
          confirmText={pending.action === "restore" ? t("archive.restore") : t("archive.delete_forever")}
        />
      )}
    </Container>
  );
}
