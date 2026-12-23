import { PermissionGuard } from "@/core/components/ui/PermissionGuard";
import { useTranslation } from "react-i18next";
import { LuBuilding } from "react-icons/lu";

import { Box, Heading, HStack, Icon, Text } from "@chakra-ui/react";

import AddBuildungs from "../components/Buildings_Floors/AddBuildungs";
import AddFloors from "../components/Buildings_Floors/AddFloors";
import AddUnits from "../components/Buildings_Floors/AddUnits";
import SiteHierarchy from "../components/Buildings_Floors/SiteHierarchy";
import { ImportAndExportButtons } from "../components/Buildings_Floors/ImportAndExportButtons";

export default function Buildings_Floors() {
  const { t } = useTranslation("sites");

  return (
    <Box as="section" mt={4} p={4}>
      <Heading>
        <HStack>
          <Icon as={LuBuilding} />
          <Text fontSize="xl">
            {t("buildings_floors.title", "Buildings and Floors")}
          </Text>
        </HStack>
        <Text fontSize="xs" color="gray.500">
          {t("buildings_floors.description", "Buildings and Floors Management")}
        </Text>
      </Heading>

      <PermissionGuard permission="sites.edit">
        <HStack flexWrap="wrap">
          <HStack gap={2} flexWrap="wrap">
            <AddBuildungs />
            <AddFloors />
            <AddUnits />
          </HStack>
          <ImportAndExportButtons />
        </HStack>
      </PermissionGuard>

      <SiteHierarchy />
    </Box>
  );
}
