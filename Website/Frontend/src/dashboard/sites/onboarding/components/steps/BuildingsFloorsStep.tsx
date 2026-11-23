import { useGetBuildings } from "@/dashboard/requests/hooks/requestsQueries";
import AddBuildungs from "@/dashboard/sites/components/Buildings_Floors/AddBuildungs";
import AddFloors from "@/dashboard/sites/components/Buildings_Floors/AddFloors";
import AddUnits from "@/dashboard/sites/components/Buildings_Floors/AddUnits";
import { ImportAndExportButtons } from "@/dashboard/sites/components/Buildings_Floors/ImportAndExportButtons";
import SiteHierarchy from "@/dashboard/sites/components/Buildings_Floors/SiteHierarchy";
import { Box, HStack, Text, VStack } from "@chakra-ui/react";
import { useTranslation } from "react-i18next";
import { useParams } from "react-router-dom";

export default function BuildingsFloorsStep() {
  const { t } = useTranslation("sites");
  const { id: siteId } = useParams();

  const { data: buildingsResponse } = useGetBuildings({ site_id: siteId });
  const buildings = (buildingsResponse?.data?.data as any[]) || [];

  return (
    <VStack align="stretch" gap={4}>
      <Text fontWeight="semibold">
        {t("buildings_floors.title", "Buildings and Floors")}
      </Text>
      <HStack
        justifyContent="space-between"
        gap={3}
        alignItems={{ base: "stretch", xl: "center" }}
        flexWrap="wrap"
      >
        <HStack gap={3} flexWrap="wrap">
          <AddBuildungs />
          <AddFloors />
          <AddUnits />
        </HStack>
        <ImportAndExportButtons />
      </HStack>

      <Box
        border="1px solid"
        borderColor="border"
        borderRadius="md"
        p={2}
        maxH="400px"
        overflowY="auto"
      >
        <SiteHierarchy />
      </Box>

      <VStack align="start" fontSize="xs" color="gray.500">
        <Text>
          • {t("onboarding:buildings_floors.building_count", "Buildings Count")}
          : {buildings.length}
        </Text>
      </VStack>
    </VStack>
  );
}
