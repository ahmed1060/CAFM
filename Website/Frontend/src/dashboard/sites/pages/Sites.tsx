import TopBar from "@/core/components/layout/pages/Topbar";
import {
  Badge,
  Button,
  Container,
  HStack,
  Text,
  VStack,
} from "@chakra-ui/react";
import { useTranslation } from "react-i18next";
import { useMemo, useState } from "react";
import { useGetSites } from "../hooks/sitesQueries";
import SitesFilters from "../components/SitesFilters";
import type { SitesFiltersType, SiteType } from "../types/sites.types";
import BaseTable, {
  type ColumnProps,
} from "@/core/components/ui/tables/BaseTable";
import SiteStatus from "../components/SiteStatus";
import { siteTypeOptions } from "../utils/sites.constants";
import { LuBuilding2, LuEye, LuMapPin, LuTrash2 } from "react-icons/lu";
import { Link } from "react-router";
import ImportSitesModal from "../components/ImportSitesModal";
import ExportButton from "@/core/components/ui/buttons/ExportButton";
import CreateSiteModal from "../components/createSite/CreateSiteModal";
import { useDeleteSite, useExportSites } from "../hooks/sitesMutations";
import DeleteSiteConfirmation from "../components/DeleteSiteConfirmation";
import { useIsSuperAdmin } from "../hooks/archivedSites";

import { usePermissions } from "@/core/hooks/usePermissions";
import { FiSettings } from "react-icons/fi";
import { a11yLabel } from "@/core/utils/a11y";

export default function Sites() {
  const { checkPermission } = usePermissions();
  const isSuperAdmin = useIsSuperAdmin();
  const { t, i18n } = useTranslation("sites");
  const [params, setParams] = useState<SitesFiltersType>({
    page: 1,
    per_page: 10,
  });

  const { data, isFetching, isError, refetch } = useGetSites(params, {
    enabled: checkPermission("sites.view_list"),
  });

  const sites = data?.data?.data || [];
  const meta = data?.data?.meta;
  const { mutate: exportSites, isPending: isExporting } = useExportSites();

  const { mutate: deleteSite, isPending: isDeleting } = useDeleteSite();
  const [isDeleteDialogOpen, setIsDeleteDialogOpen] = useState(false);
  const [selectedSiteId, setSelectedSiteId] = useState<number | null>(null);

  const selectedSite = useMemo(
    () => sites.find((s: SiteType) => s.id === selectedSiteId),
    [sites, selectedSiteId],
  );

  const handleDeleteSite = (id: number) => {
    deleteSite(id, {
      onSuccess: () => {
        setIsDeleteDialogOpen(false);
      },
    });
  };

  const currentLang = i18n.language as "en" | "ar";

  const columns: ColumnProps<SiteType>[] = [
    {
      id: "company",
      name: t("table.company"),
      render: (item) => (
        <Text fontWeight="semibold">{item.company?.name || "-"}</Text>
      ),
    },
    {
      id: "name",
      name: t("table.site_name"),
      render: (item) => (
        <Text fontWeight="semibold" display="flex" alignItems="center" gap={2}>
          <LuBuilding2 /> {item.name[currentLang]}
        </Text>
      ),
    },
    {
      id: "location",
      name: t("table.location"),
      render: (item) => (
        <Text fontSize="sm" display="flex" alignItems="center" gap={2}>
          <LuMapPin /> {item.city}, {item.country}
        </Text>
      ),
    },
    {
      id: "type",
      name: t("table.type"),
      render: (item) => (
        <Badge
          variant="outline"
          colorPalette={
            siteTypeOptions.find((opt) => opt.value == item.site_type)?.color
          }>
          {siteTypeOptions
            .find(
              (opt) => opt.value == item.site_type && opt.value !== undefined,
            )
            ?.label?.replace(" ", "_") || " - - -"}
        </Badge>
      ),
    },
    {
      id: "status",
      name: t("table.status"),
      render: (item) => <SiteStatus status={item.status} />,
    },
    {
      id: "assets",
      name: t("table.assets"),
      render: (item) => (
        <VStack gap="0">
          <Text fontWeight="bold">{item.assets_count}</Text>
          <Text fontSize="xs" color="gray.500">
            {item.active_assets_count} {t("status.active")}
          </Text>
        </VStack>
      ),
    },
    {
      id: "employees",
      name: t("table.employees"),
      render: (item) => item.users_count,
    },
    {
      id: "open_requests",
      name: t("table.open_requests"),
      render: (item) => (
        <Badge colorPalette="yellow">{item.open_requests_count}</Badge>
      ),
    },
    {
      id: "overdue_ppm",
      name: t("table.overdue_ppm"),
      render: (item) => (
        <Badge colorPalette="red">{item.overdue_ppm_count}</Badge>
      ),
    },
    {
      id: "manager",
      name: t("table.manager"),
      render: (item) => item.manager?.full_name || "-",
    },
    {
      id: "actions",
      name: t("table.actions"),
      render: (item) => (
        <HStack justifyContent="center">
          {(item.status === 4 && (
            <HStack>
              {checkPermission("onboarding") && (
                <Button asChild variant="solid" colorPalette="blue" size="sm"><Link to={`/sites/${item.id}/onboarding`}>
                    {t("actions.start_onboarding")}
                  </Link></Button>
              )}
              {checkPermission("sites.delete") && (
                <Button aria-label={a11yLabel("delete")}
                  variant="outline"
                  size="sm"
                  colorPalette="red"
                  onClick={() => {
                    setSelectedSiteId(item.id);
                    setIsDeleteDialogOpen(true);
                  }}>
                  <LuTrash2 />
                </Button>
              )}
            </HStack>
          )) || (
            <HStack>
              {checkPermission("sites.view_details") && (
                <Button aria-label={a11yLabel("view")} asChild variant="outline" size="sm"><Link to={`/sites/${item.id}`}>
                    <LuEye />
                  </Link></Button>
              )}

              {checkPermission("sites.edit") && (
                <Button aria-label={a11yLabel("settings")} asChild variant="outline" size="sm" colorPalette="blue"><Link to={`/sites/${item.id}/settings`}>
                    <FiSettings />
                  </Link></Button>
              )}

              {checkPermission("sites.delete") && (
                <Button aria-label={a11yLabel("delete")}
                  variant="outline"
                  size="sm"
                  colorPalette="red"
                  onClick={() => {
                    setSelectedSiteId(item.id);
                    setIsDeleteDialogOpen(true);
                  }}>
                  <LuTrash2 />
                </Button>
              )}
            </HStack>
          )}
        </HStack>
      ),
    },
  ];

  const handleFiltersChange = (filters: SitesFiltersType) => {
    setParams((prev) => ({ ...prev, ...filters, page: 1 }));
  };

  const handleSearch = (val: string) => {
    setParams((prev) => ({ ...prev, search: val, page: 1 }));
  };

  const handleExport = () => {
    const exportParams = { ...params };
    delete (exportParams as any).page;
    delete (exportParams as any).per_page;
    exportSites(exportParams, {
      onSuccess: (response: any) => {
        const url = window.URL.createObjectURL(new Blob([response.data]));
        const link = document.createElement("a");
        link.href = url;
        link.setAttribute("download", `sites_${new Date().getTime()}.xlsx`);
        document.body.appendChild(link);
        link.click();
        link.remove();
        window.URL.revokeObjectURL(url);
      },
    });
  };

  return (
    <Container fluid>
      {selectedSite && (
        <DeleteSiteConfirmation
          isOpen={isDeleteDialogOpen}
          setIsOpen={setIsDeleteDialogOpen}
          isPending={isDeleting}
          siteId={selectedSite.id}
          siteName={selectedSite.name[currentLang]}
          siteCreatedAt={selectedSite.created_at}
          handleDelete={() => handleDeleteSite(selectedSite.id)}
        />
      )}
      <VStack alignItems="stretch" gap={6}>
        <TopBar
          title={t("header.title")}
          description={t("header.description")}
        />

        <SitesFilters
          count={sites.length}
          total={meta?.total || 0}
          onFiltersChange={handleFiltersChange}
        />

        <BaseTable
          isLoading={isFetching}
          isError={isError}
          onRetry={() => refetch()}
          columns={columns as any}
          items={sites}
          hideSearch={true}
          length={meta?.total || 0}
          pageSize={params.per_page || 10}
          page={params.page || 1}
          tableHeadingSlot={
            <HStack justifyContent="space-between" w="full">
              <HStack>
                {checkPermission("sites.import_bulk") && (
                  <ImportSitesModal params={params} />
                )}{" "}
                {checkPermission("sites.export") && (
                  <ExportButton
                    loading={isExporting}
                    label={t("actions.export")}
                    onExport={handleExport}
                  />
                )}
              </HStack>
              <HStack>
                {isSuperAdmin && (
                  <Button asChild variant="outline" size="sm"><Link to="/sites/archived">
                    {t("archive.title")}
                  </Link></Button>
                )}
                {checkPermission("sites.create") && <CreateSiteModal />}
              </HStack>
            </HStack>
          }
          onSearch={handleSearch}
          onPageChange={(page) => setParams({ ...params, page })}
          onChangePageSize={(value) =>
            setParams({ ...params, per_page: Number(value) })
          }
        />
      </VStack>
    </Container>
  );
}
