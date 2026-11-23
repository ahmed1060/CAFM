import { HStack, Text, VStack, Button, Badge, Stack } from "@chakra-ui/react";
import { useTranslation } from "react-i18next";
import { useGetAssets } from "@/dashboard/assets/hooks/assetsQueries";
import { useEffect, useState } from "react";
import ImportAssetsModal from "@/dashboard/assets/components/ImportAssetsModal";
import RegisterNewAssetModal from "@/dashboard/assets/components/registerNewAsset/RegisterNewAssetModal";
import { useParams } from "react-router";
import OnboardingAssetsTable from "../tables/OnboardingAssetsTable";
import BaseDialog from "@/core/components/ui/dialogs/BaseDialog";
import { useDeleteAsset } from "@/dashboard/assets/hooks/assetsMutations";
import type { AssetsType } from "@/dashboard/assets/types/assets.types";

interface AssetsStepProps {
  onUpdate: (count: number) => void;
}

export default function AssetsStep({ onUpdate }: AssetsStepProps) {
  const { t, i18n } = useTranslation("assets");
  const { id: siteId } = useParams();
  const [params, setParams] = useState<any>({
    page: 1,
    per_page: 10,
    site_id: siteId,
  });

  const [isDeleteOpen, setIsDeleteOpen] = useState(false);
  const [selectedAsset, setSelectedAsset] = useState<AssetsType | null>(null);
  const [editAsset, setEditAsset] = useState<AssetsType | null>(null);

  const { data: assetsData, isFetching } = useGetAssets(params);
  const { mutate: deleteAsset, isPending: isDeleting } = useDeleteAsset();

  const assets = assetsData?.data?.data || [];
  const meta = assetsData?.data?.meta;
  const count = meta?.total || 0;

  useEffect(() => {
    onUpdate(count);
  }, [count, onUpdate]);

  const handlePageChange = (page: number) => {
    setParams((prev: any) => ({ ...prev, page }));
  };

  const handlePageSizeChange = (per_page: string) => {
    setParams((prev: any) => ({
      ...prev,
      per_page: Number(per_page),
      page: 1,
    }));
  };

  const handleSearch = (search_key: string) => {
    setParams((prev: any) => ({ ...prev, search_key, page: 1 }));
  };

  const handleDelete = () => {
    if (selectedAsset) {
      deleteAsset(selectedAsset.id, {
        onSuccess: () => {
          setIsDeleteOpen(false);
          setSelectedAsset(null);
        },
      });
    }
  };

  return (
    <VStack align="stretch" gap={4}>
      <BaseDialog
        title={t("onboarding:modals.delete_asset")}
        description={t("onboarding:modals.delete_asset_desc")}
        open={isDeleteOpen}
        onOpenChange={(e) => setIsDeleteOpen(e.open)}
      >
        <Text mb="4">
          {t("onboarding:modals.confirm_delete_msg")}{" "}
          <Badge colorPalette="red">
            {selectedAsset?.name?.[i18n.language as "en" | "ar"] ||
              selectedAsset?.name?.en}
          </Badge>
          ?
        </Text>
        <HStack justify="end" gap={3}>
          <Button variant="outline" onClick={() => setIsDeleteOpen(false)}>
            {t("onboarding:actions.cancel")}
          </Button>
          <Button
            colorPalette="red"
            loading={isDeleting}
            onClick={handleDelete}
          >
            {t("onboarding:actions.delete")}
          </Button>
        </HStack>
      </BaseDialog>

      <OnboardingAssetsTable
        items={assets}
        isLoading={isFetching}
        total={count}
        page={params.page}
        pageSize={params.per_page}
        onPageChange={handlePageChange}
        onPageSizeChange={handlePageSizeChange}
        onSearch={handleSearch}
        onEdit={(asset) => setEditAsset(asset)}
        onDelete={(asset) => {
          setSelectedAsset(asset);
          setIsDeleteOpen(true);
        }}
        tableHeadingSlot={
          <Stack
            direction={{ base: "column", md: "row" }}
            justifyContent="space-between"
            alignItems="center"
          >
            <Text fontWeight="semibold" px="2">
              {t("onboarding:lists.assets_list")} ({count})
            </Text>
            <ImportAssetsModal params={{ site_id: siteId }} />
            <RegisterNewAssetModal />
          </Stack>
        }
      />

      {editAsset && (
        <RegisterNewAssetModal
          asset={editAsset}
          triggerMode="controlled"
          open={!!editAsset}
          onOpenChange={(open) => {
            if (!open) setEditAsset(null);
          }}
        />
      )}
    </VStack>
  );
}
