import { HStack, Text, VStack } from "@chakra-ui/react";
import ActionButtons from "./ActionButtons";
import { useState } from "react";
import { useTranslation } from "react-i18next";
import DeleteUnitDialog from "./DeleteUnitDialog";
import EditUnitDialog from "./EditUnitDialog";
import type { UnitType } from "../../types/sites.types";

type Lang = "en" | "ar";

export default function UnitRow({
  unit,
}: {
  unit: UnitType;
}) {
  const { i18n } = useTranslation("sites");
  const currentLang = i18n.language as Lang;

  return (
    <VStack alignItems="start" gap="0">
      <HStack gap="2" alignItems="center">
        <Text fontSize="sm" fontWeight="semibold" color="gray.800">
          {unit.name[currentLang] || unit.name.en}
        </Text>
      </HStack>
      {unit.description && unit.description[currentLang] && (
        <Text fontSize="xs" color="gray.500">
          {unit.description[currentLang]}
        </Text>
      )}
    </VStack>
  );
}

export function UnitActions({ unit }: { unit: UnitType }) {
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

      <DeleteUnitDialog
        isOpen={isDeleteOpen}
        setIsOpen={setIsDeleteOpen}
        item={unit}
      />

      <EditUnitDialog
        isOpen={isEditOpen}
        setIsOpen={setIsEditOpen}
        item={unit}
      />
    </>
  );
}
