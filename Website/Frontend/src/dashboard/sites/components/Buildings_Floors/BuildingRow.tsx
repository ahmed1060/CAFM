import { Badge, Box, HStack, Text, VStack } from "@chakra-ui/react";
import ActionButtons from "./ActionButtons";
import { useState } from "react";
import { useTranslation } from "react-i18next";
import DeleteBuildingDialog from "./DeleteBuildingDialog";
import EditBuildingDialog from "./EditBuildingDialog";
import type { BuildingType } from "@/dashboard/requests/types/requests.types";
import { useGetFloors } from "@/dashboard/requests/hooks/requestsQueries";
import { useIsMutating } from "@tanstack/react-query";

type Lang = "en" | "ar";

interface BuildingRowProps {
  building: BuildingType;
  isSelected?: boolean;
  onClick?: () => void;
}

export default function BuildingRow({
  building,
  isSelected,
  onClick,
}: BuildingRowProps) {
  const { i18n } = useTranslation("sites");
  const lang = i18n.language as Lang;

  const isDeleting =
    useIsMutating({ mutationKey: ["delete-building", building.id] }) > 0 ||
    useIsMutating({ mutationKey: ["delete-building", building.id.toString()] }) > 0;

  // Fetch floors to get the floor count
  const { data: floorsResponse } = useGetFloors(building.id, {
    enabled: !isDeleting,
  });
  const floors = floorsResponse?.data?.data || [];

  return (
    <Box
      onClick={onClick}
      cursor="pointer"
      mx="-12px"
      my="-8px"
      px="12px"
      py="8px"
      bg={isSelected ? "brand.600" : "transparent"}
      color={isSelected ? "white" : "inherit"}
      _hover={!isSelected ? { bg: "gray.50" } : undefined}
      w="full"
      h="full"
      transition="all 0.2s">
      <HStack justify="space-between" w="full" py={1}>
        {/* building name and description */}
        <VStack alignItems="start" gap="0">
          <Text
            fontSize="sm"
            fontWeight="semibold"
            color={isSelected ? "white" : "gray.800"}>
            {building.name[lang] || building.name.en}
          </Text>
          {building.description && building.description[lang] && (
            <Text fontSize="xs" color={isSelected ? "brand.100" : "gray.500"}>
              {building.description[lang]}
            </Text>
          )}
        </VStack>
        {/* padge with number of floors */}
        <HStack gap="2" alignItems="center">
          <Badge
            fontSize="10px"
            variant="surface"
            borderRadius="full"
            bg={isSelected ? "brand.700" : "gray.100"}
            color={isSelected ? "white" : "gray.700"}>
            {floors.length > 1
              ? `${floors.length} Floors`
              : `${floors.length} Floor`}
          </Badge>
        </HStack>
      </HStack>
    </Box>
  );
}

export function BuildingActions({
  building,
  onDelete,
}: {
  building: BuildingType;
  onDelete?: () => void;
}) {
  const [isDeleteOpen, setIsDeleteOpen] = useState(false);
  const [isEditOpen, setIsEditOpen] = useState(false);

  return (
    <>
      <ActionButtons
        onEdit={{
          onClick: () => setIsEditOpen(true),
        }}
        onDelete={{
          onClick: () => setIsDeleteOpen(true),
        }}
      />

      <DeleteBuildingDialog
        isOpen={isDeleteOpen}
        setIsOpen={setIsDeleteOpen}
        item={building}
        onDelete={onDelete}
      />

      <EditBuildingDialog
        isOpen={isEditOpen}
        setIsOpen={setIsEditOpen}
        item={building}
      />
    </>
  );
}
