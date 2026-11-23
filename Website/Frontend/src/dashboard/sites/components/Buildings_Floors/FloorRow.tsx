import { Badge, Box, HStack, Text, VStack } from "@chakra-ui/react";
import ActionButtons from "./ActionButtons";
import { useState } from "react";
import { useTranslation } from "react-i18next";
import DeleteFloorDialog from "./DeleteFloorDialog";
import EditFloorDialog from "./EditFloorDialog";
import type { FloorType } from "../../types/sites.types";
import { useGetUnitsByFloor } from "../../hooks/sitesQueries";
import { useIsMutating } from "@tanstack/react-query";

type Lang = "en" | "ar";

interface FloorRowProps {
  floor: FloorType;
  isSelected?: boolean;
  onClick?: () => void;
}

export default function FloorRow({
  floor,
  isSelected,
  onClick,
}: FloorRowProps) {
  const { i18n } = useTranslation("sites");
  const currentLang = i18n.language as Lang;

  const isDeleting =
    useIsMutating({ mutationKey: ["delete-floor", floor.id] }) > 0 ||
    useIsMutating({ mutationKey: ["delete-floor", floor.id.toString()] }) > 0;

  // Fetch units to calculate occupancy rate and count units
  const { data: unitsResponse } = useGetUnitsByFloor(floor.id, undefined, {
    enabled: !isDeleting,
  });
  const units = unitsResponse?.data?.data || [];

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
        <VStack alignItems="start" gap="0">
          <Text
            fontSize="sm"
            fontWeight="semibold"
            color={isSelected ? "white" : "gray.800"}>
            {floor.name[currentLang] || floor.name.en}
          </Text>
          {floor.description && floor.description[currentLang] && (
            <Text fontSize="xs" color={isSelected ? "brand.100" : "gray.500"}>
              {floor.description[currentLang]}
            </Text>
          )}
        </VStack>
        <HStack gap="3" alignItems="center">
          <VStack gap="1" align="end">
            <Badge
              fontSize="11px"
              colorScheme="brand"
              variant={isSelected ? "solid" : "outline"}
              color={isSelected ? "white" : "gray.500"}
              bg={isSelected ? "green.500" : "gray.50"}
              fontWeight="medium">
              {units.length} {units.length === 1 ? "Unit" : "Units"}
            </Badge>
          </VStack>
        </HStack>
      </HStack>
    </Box>
  );
}

export function FloorActions({
  floor,
  onDelete,
}: {
  floor: FloorType;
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

      <DeleteFloorDialog
        isOpen={isDeleteOpen}
        setIsOpen={setIsDeleteOpen}
        item={floor}
        onDelete={onDelete}
      />

      <EditFloorDialog
        isOpen={isEditOpen}
        setIsOpen={setIsEditOpen}
        item={floor}
      />
    </>
  );
}
