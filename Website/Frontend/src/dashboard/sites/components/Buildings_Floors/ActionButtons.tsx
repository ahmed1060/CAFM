import { useTranslation } from "react-i18next";
import { usePermissions } from "@/core/hooks/usePermissions";
import { HStack, IconButton } from "@chakra-ui/react";
import { FiEdit, FiTrash2 } from "react-icons/fi";

export default function ActionButtons({
  onEdit,
  onDelete,
}: {
  onEdit?: { onClick: () => void };
  onDelete?: { onClick: () => void };
}) {
  const { t } = useTranslation();
  const { checkPermission } = usePermissions();
  if (!checkPermission("sites.edit")) return null;

  return (
    <HStack gap="1">
      <IconButton
        aria-label={t("a11y.edit")}
        size="xs"
        variant="ghost"
        color="gray.500"
        onClick={onEdit?.onClick}
      >
        <FiEdit />
      </IconButton>
      {checkPermission("sites.delete_locations") && (
        <IconButton
          aria-label={t("actions.delete")}
          size="xs"
          variant="ghost"
          color="red.500"
          onClick={onDelete?.onClick}
        >
          <FiTrash2 size={16} />
        </IconButton>
      )}
    </HStack>
  );
}
