import PageHeader from "@/core/components/layout/pages/PageHeader";
import {
  Badge,
  Button,
  Container,
  GridItem,
  HStack,
  SimpleGrid,
  VStack,
} from "@chakra-ui/react";
import { LuShield } from "react-icons/lu";
import { FaEdit } from "react-icons/fa";
import AssetInformation from "../components/assetDetails/AssetInformation";
import AssetHealth from "../components/assetDetails/AssetHealth";
import LocationInformation from "../components/assetDetails/LocationInformation";
import IndustrialInfoCard from "../industrial/IndustrialInfoCard";
import MachineCounterCard from "../industrial/MachineCounterCard";
import MachineSparePartsCard from "@/dashboard/spareParts/MachineSparePartsCard";
import AssetScheduleCard from "../components/assetDetails/AssetScheduleCard";
import { AiOutlineTool } from "react-icons/ai";
import RecentMaintenanceHistory from "../components/assetDetails/RecentMaintenanceHistory";
import RelatedPPMPlans from "../components/assetDetails/RelatedPPMPlans";
import { AssetImagesSection } from "../components/assetDetails/AssetImagesSection";
import { useParams, Link } from "react-router";
import { useGetAssetById } from "../hooks/assetsQueries";
import BaseLoader from "@/core/components/ui/loaders/BaseLoader";
import QrCodeModal from "../components/assetDetails/QrCodeModal";
import { useTranslation } from "react-i18next";
import { usePermissions } from "@/core/hooks/usePermissions";
import NotFound from "@/core/components/ui/NotFound";

export default function AssetDetails() {
  const { checkPermission } = usePermissions();
  const { t, i18n } = useTranslation("assets");
  const currentLang = (i18n.language || "en") as "en" | "ar";
  const { id } = useParams();
  const { data, isFetching } = useGetAssetById(id!);
  const asset = data?.data?.data;

  if (isFetching) return <BaseLoader h="100vh" size="lg" />;

  if (!asset) return <NotFound />;
  return (
    <Container>
      <PageHeader
        backButtonLabel={t("details.back_to_assets")}
        backButtonTo="/assets"
        title={asset?.name?.[currentLang] || asset?.name?.en || ""}
        description={asset?.serial_number ?? ""}
        rightSlot={
          <HStack>
            {checkPermission("assets.edit") && (
              <Button variant="outline" size="sm" asChild>
                <Link to={`/assets/${id}/edit`}>
                  <FaEdit />
                  {t("edit_asset")}
                </Link>
              </Button>
            )}
            <QrCodeModal asset={asset!} />
          </HStack>
        }>
        {asset?.category_hierarchy?.category && (
          <Badge colorPalette="green">
            {asset.category_hierarchy.category.name?.[currentLang] ||
              asset.category_hierarchy.category.name?.en}
          </Badge>
        )}
      </PageHeader>
      <SimpleGrid columns={{ base: 1, lg: 3 }} gap="4" pt="4">
        <GridItem colSpan={{ base: 1, lg: 2 }}>
          <VStack alignItems="stretch" gap="4">
            <AssetInformation asset={asset!} />
            {/* V7 / CAFM Industrial (S1): shown for industrial assets only */}
            <IndustrialInfoCard asset={asset!} />
            {/* V7 / CAFM Industrial (S5): running-hours counter and machine-schedule plans */}
            <MachineCounterCard assetId={asset!.id} isIndustrial={Number((asset as any).asset_domain) === 2} />
            {/* V7 parts catalog: the machine's spare parts list (Industrial only) */}
            <MachineSparePartsCard assetId={asset!.id} isIndustrial={Number((asset as any).asset_domain) === 2} />
            <LocationInformation asset={asset!} />
            <AssetScheduleCard
              title={
                <>
                  <AiOutlineTool /> {t("details.maintenance_schedule")}
                </>
              }
              items={[
                {
                  label: t("details.last_maintenance"),
                  date: asset?.last_maintenance_date ?? "",
                },
                {
                  label: t("details.next_maintenance"),
                  date: asset?.next_maintenance_date ?? "",
                },
              ]}
            />
            <AssetScheduleCard
              title={
                <>
                  <LuShield /> {t("details.warranty_information")}
                </>
              }
              items={[
                {
                  label: t("details.installation_date"),
                  date: asset?.installation_date ?? "",
                },
                {
                  label: t("details.warranty_expiry"),
                  date: asset?.warranty_expiry ?? "",
                },
              ]}
            />
            <AssetImagesSection asset={asset!} />
            <RecentMaintenanceHistory history={asset?.maintenance_log || []} />
          </VStack>
        </GridItem>
        <GridItem>
          <VStack alignItems="stretch" gap="4">
            <AssetHealth health={asset?.asset_health} />
            <RelatedPPMPlans ppmPlans={asset?.ppm_plans ?? []} />
          </VStack>
        </GridItem>
      </SimpleGrid>
    </Container>
  );
}
