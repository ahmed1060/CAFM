import { useTranslation } from "react-i18next";
import { HStack, IconButton } from "@chakra-ui/react";
import { FiEdit, FiEye, FiTrash2 } from "react-icons/fi";

export default function ActionButtons({
  onView,
  onEdit,
  onDelete,
}: {
  onView?: { onClick: () => void };
  onEdit?: { onClick: () => void };
  onDelete?: { onClick: () => void };
}) {
  const { t } = useTranslation();
  return (
    <HStack gap="1">
      {onView && (
        <IconButton
          aria-label={t("a11y.view")}
          size="xs"
          variant="ghost"
          color="gray.500"
          onClick={onView.onClick}
        >
          <FiEye />
        </IconButton>
      )}
      {onEdit && (
        <IconButton
          aria-label={t("a11y.edit")}
          size="xs"
          variant="ghost"
          color="gray.500"
          onClick={onEdit.onClick}
        >
          <FiEdit />
        </IconButton>
      )}
      {onDelete && (
        <IconButton
          aria-label={t("actions.delete")}
          size="xs"
          variant="ghost"
          color="red.500"
          onClick={onDelete.onClick}
        >
          <FiTrash2 size={16} />
        </IconButton>
      )}
    </HStack>
  );
}
