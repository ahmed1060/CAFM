import BaseTable, {
  type ColumnProps,
} from "@/core/components/ui/tables/BaseTable";
import {
  Badge,
  Box,
  Button,
  Code,
  HStack,
  Icon,
  Image,
  Text,
  VStack,
} from "@chakra-ui/react";
import { useState } from "react";
import { useTranslation } from "react-i18next";
import { Link } from "react-router";
import { LuEye, LuPencil, LuQrCode, LuTrash2 } from "react-icons/lu";
import moment from "moment";
import type { AssetsFiltersType, AssetsType } from "../types/assets.types";
import AssetsStatus from "./AssetsStatus";
import ImportAssetsModal from "./ImportAssetsModal";
import RegisterNewAssetModal from "./registerNewAsset/RegisterNewAssetModal";
import ReserveSerialNumberModal from "./reserveSerialNumbers/ReserveSerialNumberModal";
import QrCodeModal from "./assetDetails/QrCodeModal";
import ExportButton from "@/core/components/ui/buttons/ExportButton";
import BaseDialog from "@/core/components/ui/dialogs/BaseDialog";
import BaseLoader from "@/core/components/ui/loaders/BaseLoader";
import { Tooltip } from "@/core/components/ui/tooltip";
import { usePermissions } from "@/core/hooks/usePermissions";
import { useDeleteAsset, useExportAssets } from "../hooks/assetsMutations";
import { a11yLabel, keyboardClick } from "@/core/utils/a11y";

interface AssetsTableProps {
  items: AssetsType[];
  isLoading: boolean;
  total: number;
  page: number;
  pageSize: number;
  params: AssetsFiltersType;
  onPageChange: (page: number) => void;
  onPageSizeChange: (pageSize: string) => void;
}

export default function AssetsTable({
  items,
  isLoading,
  total,
  page,
  pageSize,
  params,
  onPageChange,
  onPageSizeChange,
}: AssetsTableProps) {
  const { checkPermission } = usePermissions();
  const { t, i18n } = useTranslation("assets");
  const currentLang = i18n.language as "en" | "ar";

  const { mutate: deleteAsset, isPending: isDeleting } = useDeleteAsset();
  const { mutate: exportAssets, isPending: isExporting } = useExportAssets();
  const [isDeleteModalOpen, setIsDeleteModalOpen] = useState(false);
  const [selectedItem, setSelectedItem] = useState<AssetsType | null>(null);

  const handleExport = () => {
    const exportParams = { ...params };
    delete exportParams.page;
    delete exportParams.per_page;
    exportAssets(exportParams, {
      onSuccess: (response: any) => {
        const url = window.URL.createObjectURL(new Blob([response.data]));
        const link = document.createElement("a");
        link.href = url;
        link.setAttribute("download", `assets_${new Date().getTime()}.xlsx`);
        document.body.appendChild(link);
        link.click();
        link.remove();
        window.URL.revokeObjectURL(url);
      },
    });
  };

  const handleDeleteAsset = (id: number) => {
    deleteAsset(id, {
      onSuccess: () => {
        setIsDeleteModalOpen(false);
        setSelectedItem(null);
      },
    });
  };

  const columns: ColumnProps<AssetsType>[] = [
    {
      id: "Serial_Number",
      name: t("table.serial_number"),

      render: (item) => (
        <HStack gap="0">
          <QrCodeModal asset={item!}>
            <Tooltip
              positioning={{ placement: "top" }}
              interactive
              openDelay={0}
              closeDelay={200}
              contentProps={{
                borderColor: "brand.600",
                borderWidth: "8px",
                bg: "white",
                borderRadius: "xl",
                boxShadow: "2xl",
                p: "5",
                pointerEvents: "auto",
              }}
              content={
                <Box>
                  <VStack gap="4">
                    <Image
                      src={item.qr_code_url}
                      alt="QR Code"
                      boxSize="150px"
                      loading="lazy"
                      borderRadius="md"
                    />

                    <Box pointerEvents="auto">
                      <Button variant="outline" size="xs" fontWeight="semibold">
                        {t("details.qr_code.view_qr")}
                      </Button>
                    </Box>
                  </VStack>
                </Box>
              }>
              <HStack>
                <Icon
                  color="brand.500"
                  _hover={{ cursor: "pointer" }}
                  {...keyboardClick} onClick={() => {}}
                  size="md">
                  <LuQrCode />
                </Icon>
              </HStack>
            </Tooltip>
          </QrCodeModal>

          <Code fontSize="sm" variant="plain">
            {item.serial_number}
          </Code>
        </HStack>
      ),
    },
    {
      id: "Asset_Name",
      name: t("table.asset_name"),
      render: (item) => (
        <Text fontWeight="semibold">
          {item.name?.[currentLang] || item.name?.en || "- - -"}
        </Text>
      ),
    },
    {
      id: "Category",
      name: t("table.category"),
      render: (item) => (
        <VStack alignItems="stretch" gap="0">
          <Text fontWeight="semibold">
            {item.category_hierarchy?.category?.name?.[currentLang] ||
              item.category_hierarchy?.category?.name?.en}
          </Text>
          <Text fontSize="sm" color="gray.500">
            {item.category_hierarchy?.sub_category?.name?.[currentLang] ||
              item.category_hierarchy?.sub_category?.name?.en}
          </Text>
        </VStack>
      ),
    },
    {
      id: "Type",
      name: t("table.type"),
      render: (item) =>
        item.category_hierarchy?.type?.name?.[currentLang] ||
        item.category_hierarchy?.type?.name?.en ||
        "- - -",
    },
    {
      id: "Site",
      name: t("table.site"),
      render: (item) =>
        item.site?.name?.[currentLang] || item.site?.name?.en || "- - -",
    },
    {
      id: "Status",
      name: t("table.status"),
      render: (item) =>
        item.status ? <AssetsStatus status={item.status} /> : "- - -",
    },
    {
      id: "Manufacturer",
      name: t("table.manufacturer"),
      render: (item) => (
        <VStack alignItems="stretch" gap="0">
          <Text>{item.manufacturer || "- - -"}</Text>
          <Text fontSize="sm" color="gray.500">
            {item.model || "- - -"}
          </Text>
        </VStack>
      ),
    },
    {
      id: "Last_Maintenance",
      name: t("table.last_maintenance"),
      render: (item) => {
        return (
          <Text>
            {item.last_maintenance_date
              ? moment(item.last_maintenance_date).format("YYYY-MM-DD")
              : "- - -"}
          </Text>
        );
      },
    },
    {
      id: "Next_Maintenance",
      name: t("table.next_maintenance"),
      render: (item) => {
        return (
          <Text>
            {item.next_maintenance_date
              ? moment(item.next_maintenance_date).format("YYYY-MM-DD")
              : "- - -"}
          </Text>
        );
      },
    },
    {
      id: "actions",
      name: t("table.actions"),
      props: {
        textAlign: "center",
      },
      render: (item) => (
        <HStack justify="center">
          {checkPermission("assets.view_details") && (
            <Button aria-label={a11yLabel("view")} asChild variant="outline" size="sm"><Link to={`/assets/${item.id}`}>
                <LuEye />
              </Link></Button>
          )}
          {checkPermission("assets.edit") && (
            <Button aria-label={a11yLabel("edit")} asChild variant="outline" size="sm" colorPalette="blue"><Link to={`/assets/${item.id}/edit`}>
                <Icon as={LuPencil} />
              </Link></Button>
          )}
          {checkPermission("assets.delete") && (
            <Button aria-label={a11yLabel("delete")}
              variant="outline"
              size="sm"
              onClick={() => {
                setIsDeleteModalOpen(true);
                setSelectedItem(item);
              }}
              colorPalette="red">
              <Icon as={LuTrash2} />
            </Button>
          )}
        </HStack>
      ),
    },
  ];

  return (
    <>
      {/* Delete Dialog */}
      <BaseDialog
        title="Delete Asset"
        description="This action cannot be undone."
        onOpenChange={() => setIsDeleteModalOpen(!isDeleteModalOpen)}
        open={isDeleteModalOpen}>
        <Text mb={"4"}>
          {" "}
          Are you sure you want to delete{" "}
          <Badge colorPalette={"red"}>
            {selectedItem?.name[currentLang] || "- - -"}
          </Badge>{" "}
          ? This will remove it from the system.
        </Text>
        <HStack justifyContent={"end"}>
          <Button onClick={() => setIsDeleteModalOpen(false)} variant="outline">
            Cancel
          </Button>
          <Button
            colorPalette="red"
            onClick={() => handleDeleteAsset(selectedItem?.id || 0)}>
            {isDeleting ? <BaseLoader /> : "Delete"}
          </Button>
        </HStack>
      </BaseDialog>

      <BaseTable
        isLoading={isLoading}
        columns={columns}
        items={items}
        length={total}
        pageSize={pageSize}
        page={page}
        tableHeadingSlot={
          <HStack justifyContent="space-between" w="full">
            <HStack>
              {checkPermission("assets.import_bulk") && (
                <ImportAssetsModal params={params} />
              )}
              {checkPermission("assets.export") && (
                <ExportButton
                  loading={isExporting}
                  label={t("actions.export")}
                  onExport={handleExport}
                />
              )}
            </HStack>
            <HStack>
              {checkPermission("assets.register") && <RegisterNewAssetModal />}
              {checkPermission("assets.update_serial") && (
                <ReserveSerialNumberModal />
              )}
            </HStack>
          </HStack>
        }
        onPageChange={onPageChange}
        onChangePageSize={onPageSizeChange}
        hideSearch={true}
      />
    </>
  );
}

