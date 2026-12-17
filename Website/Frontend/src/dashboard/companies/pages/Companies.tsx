import BaseTable, {
  type ColumnProps,
} from "@/core/components/ui/tables/BaseTable";
import {
  Badge,
  Box,
  Button,
  Container,
  HStack,
  Text,
  VStack,
} from "@chakra-ui/react";
import { useTranslation } from "react-i18next";
import CompaniesOverview from "../components/CompaniesOverview";
import CompaniesFilters, {
  type CompanyFiltersType,
} from "../components/CompaniesFilters";
import { FiEye, FiMapPin, FiPhone, FiTrash2 } from "react-icons/fi";
import { GoGear } from "react-icons/go";

import { BsEnvelope } from "react-icons/bs";
import CountTotal from "@/core/components/counters/CountTotal";
import { useGetCompanies } from "../hooks/companiesQueries";
import { useState } from "react";
import type { CompanyType } from "../types/companies.types";
import AddCompany from "./AddCompany";
import { Link } from "react-router";
import TopBar from "@/core/components/layout/pages/Topbar";
import {
  useDeleteCompany,
  useExportCompanies,
} from "../hooks/companiesMutations";
import DeleteCompanyConfermation from "../components/DeleteCompanyConfermation";
import ExportButton from "@/core/components/ui/buttons/ExportButton";
import { usePermissions } from "@/core/hooks/usePermissions";
import { PermissionGuard } from "@/core/components/ui/PermissionGuard";
import { a11yLabel } from "@/core/utils/a11y";

export default function Companies() {
  const { checkPermission } = usePermissions();
  const { t } = useTranslation("companies");
  const { t: t2 } = useTranslation();
  const [params, setParams] = useState({ page: 1, per_page: 10 });
  const { data, isFetching, isError, refetch } = useGetCompanies(params);
  const items = data?.data?.data || [];
  const meta = data?.data?.meta;
  const { mutate: deleteCompanyMutation, isPending } = useDeleteCompany();
  const [isOpen, setIsOpen] = useState(false);
  const [selectedId, setSelectedId] = useState<number | null>(null);
  const selectedItem = items.find((i) => i.id === selectedId);

  const handleDeleteCompany = (id: number) => {
    deleteCompanyMutation(id, {
      onSuccess: () => {
        setIsOpen(false);
      },
    });
  };

  const { mutate: exportCompanies, isPending: isExporting } =
    useExportCompanies();

  const handleExport = () => {
    const exportParams: any = { ...params };
    delete exportParams.page;
    delete exportParams.per_page;
    exportCompanies(exportParams, {
      onSuccess: (response: any) => {
        const url = window.URL.createObjectURL(new Blob([response.data]));
        const link = document.createElement("a");
        link.href = url;
        link.setAttribute("download", `companies_${new Date().getTime()}.xlsx`);
        document.body.appendChild(link);
        link.click();
        link.remove();
        window.URL.revokeObjectURL(url);
      },
    });
  };

  const columns: ColumnProps<CompanyType>[] = [
    {
      id: "name",
      name: t("table.company_name"),
      render: (item) => (
        <Text fontWeight="semibold" textTransform="capitalize">
          {item.name || "- - -"}
        </Text>
      ),
    },
    {
      id: "type",
      name: t("table.type"),
      render: (item) => (
        <Badge colorPalette="blue">{t(`types.${item.type}`) || "- - -"}</Badge>
      ),
    },
    {
      id: "industry",
      name: t("table.industry"),
      render: (item) => (
        <Badge colorPalette="gray">
          {t(`industries.${item.industry}`) || "- - -"}
        </Badge>
      ),
    },
    {
      id: "headquarters",
      name: t("table.headquarters"),
      render: (item) => (
        <HStack alignItems="center" truncate>
          <FiMapPin />
          {item.headquarters || "- - -"}
        </HStack>
      ),
    },
    {
      id: "contact_email",
      name: t("table.contact_email"),
      render: (item) => (
        <HStack alignItems="center">
          <BsEnvelope />
          <Text truncate>{item.contact_email || "- - -"}</Text>
        </HStack>
      ),
    },
    {
      id: "contact_phone",
      name: t("table.contact_phone"),
      render: (item) => (
        <HStack alignItems="center">
          <FiPhone />
          {item.contact_phone || "- - -"}
        </HStack>
      ),
    },
    {
      id: "sites_count",
      name: t("table.sites"),
      render: (item) => (
        <CountTotal count={item.sites_count || 0} total={item.max_sites || 0} />
      ),
    },
    {
      id: "assets_count",
      name: t("table.assets"),
      render: (item) => (
        <CountTotal
          count={item.assets_count || 0}
          total={item.max_assets || 0}
        />
      ),
    },
    {
      id: "users_count",
      name: t("table.users"),
      render: (item) => (
        <CountTotal count={item.users_count || 0} total={item.max_users || 0} />
      ),
    },
    {
      id: "actions",
      name: t2("table.actions"),
      props: {
        textAlign: "center",
      },
      render: (item) => (
        <HStack gap={2} justifyContent={"center"}>
          {/* View  */}
          <PermissionGuard permission="companies.view_details">
            <Button aria-label={a11yLabel("view")} asChild size="sm" variant="outline"><Link to={`/clients/${item.id}`}>
                <FiEye />
              </Link></Button>
          </PermissionGuard>
          {/* Edit  */}
          <PermissionGuard permission="companies.edit">
            <Button aria-label={a11yLabel("settings")} asChild size="sm" variant="outline"><Link to={`edit/${item.id}`}>
                <GoGear />
              </Link></Button>
          </PermissionGuard>
          {/* Delete button */}
          <PermissionGuard permission="companies.delete">
            <Box>
              <Button aria-label={a11yLabel("delete")}
                size="sm"
                variant="outline"
                colorPalette="red"
                onClick={() => {
                  setIsOpen(true);
                  setSelectedId(item.id);
                }}>
                <FiTrash2 />
              </Button>
            </Box>
          </PermissionGuard>
        </HStack>
      ),
    },
  ];

  const handleFilters = (value: CompanyFiltersType) => {
    setParams((prev) => ({ ...prev, ...value }));
  };
  const handleCompnaiesSearch = (val: string) => {
    setParams((prev) => ({ ...prev, search_key: val }));
  };
  const handlePageChange = (page: number) => {
    setParams((prev) => ({ ...prev, page }));
  };
  const handlePageSizeChange = (value: string) => {
    setParams((prev) => ({ ...prev, per_page: Number(value) }));
  };
  return (
    <Container fluid>
      {selectedItem && (
        <DeleteCompanyConfermation
          isOpen={isOpen}
          setIsOpen={setIsOpen}
          isPending={isPending}
          companyId={selectedItem.id}
          companyName={selectedItem.name}
          companyCreatedAt={selectedItem.created_at}
          handleDelete={() => {
            handleDeleteCompany(selectedItem.id);
          }}
        />
      )}
      <VStack alignItems="stretch" gap={6}>
        <TopBar
          title={t("header.title")}
          description={t("header.description")}
        />
        <CompaniesOverview />
        <CompaniesFilters
          count={items?.length || 0}
          total={meta?.total || 0}
          onFiltersChange={handleFilters}
        />
        <BaseTable
          isLoading={isFetching}
          isError={isError}
          onRetry={() => refetch()}
          columns={columns}
          items={items}
          searchProps={{
            bg: "bg",
          }}
          tableHeadingSlot={
            <>
              <ExportButton
                loading={isExporting}
                label={t("actions.export")}
                onExport={handleExport}
              />

              {checkPermission("companies.create") && <AddCompany />}
            </>
          }
          searchPlaceholder="Search By Client Name"
          onSearch={handleCompnaiesSearch}
          length={meta?.total || 0}
          pageSize={params.per_page}
          page={meta?.current_page || 1}
          onPageChange={handlePageChange}
          onChangePageSize={handlePageSizeChange}
        />
      </VStack>
    </Container>
  );
}
