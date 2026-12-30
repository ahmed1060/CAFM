import { Badge, Box, HStack, Text, VStack } from "@chakra-ui/react";
import ActionButtons from "./ActionButtons";
import { useState } from "react";
import { useTranslation } from "react-i18next";
import DeleteFloorDialog from "./DeleteFloorDialog";
import EditFloorDialog from "./EditFloorDialog";
import type { FloorType } from "../../types/sites.types";
import { useGetUnitsByFloor } from "../../hooks/sitesQueries";
import { useIsMutating } from "@tanstack/react-query";
import { keyboardClick } from "@/core/utils/a11y";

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
  const { t, i18n } = useTranslation("sites");
  const currentLang = i18n.language as Lang;

  // Both hooks run on every render (rules of hooks), then the results are combined.
  const deletingById = useIsMutating({ mutationKey: ["delete-floor", floor.id] });
  const deletingByKey = useIsMutating({ mutationKey: ["delete-floor", floor.id.toString()] });
  const isDeleting = deletingById > 0 || deletingByKey > 0;

  // Use units_count from the floor list when the backend sends it; fetch only otherwise (PERF-FE-03).
  const hasCount = typeof floor.units_count === "number";
  const { data: unitsResponse } = useGetUnitsByFloor(floor.id, undefined, {
    enabled: !isDeleting && !hasCount,
  });
  const unitCount = hasCount
    ? floor.units_count!
    : (unitsResponse?.data?.data || []).length;

  return (
    <Box
      {...keyboardClick} onClick={onClick}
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
              {t("hierarchy.units_count", { count: unitCount })}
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
