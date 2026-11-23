import { Button, Center, Icon, type ButtonProps } from "@chakra-ui/react";
import { useTranslation } from "react-i18next";
import { LuChevronDown, LuChevronUp } from "react-icons/lu";

interface ShowMoreProps extends ButtonProps {
  currentLimit: number;
  totalItems: number;
  onClick: () => void;
  step?: number;
  initialLimit?: number;
}

export default function ShowMore({
  currentLimit,
  totalItems,
  onClick,
  step = 5,
  initialLimit = 5,
  ...props
}: ShowMoreProps) {
  const { t } = useTranslation();

  if (totalItems <= initialLimit) return null;

  const hasMore = currentLimit < totalItems;

  return (
    <Center w="full" py={2}>
      <Button
        size="sm"
        variant="ghost"
        colorPalette="brand"
        onClick={onClick}
        {...props}
      >
        {hasMore ? (
          <>
            {t("actions.show_more", "Show More")}
            <Icon>
              <LuChevronDown />
            </Icon>
          </>
        ) : (
          <>
            {t("actions.show_less", "Show Less")}
            <Icon>
              <LuChevronUp />
            </Icon>
          </>
        )}
      </Button>
    </Center>
  );
}
