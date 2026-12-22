import i18n from "@/core/lib/i18n";
import { Box, Button, HStack, Text, VStack } from "@chakra-ui/react";

interface SolidTopBarProps {
  title: string;
  description: string;
  children?: React.ReactNode;
  props?: React.ComponentProps<typeof HStack>;
}
import { IoArrowBack } from "react-icons/io5";
import { useNavigate } from "react-router";
import { a11yLabel } from "@/core/utils/a11y";

export default function SolidTopBar({
  title,
  description,
  children,
  ...props
}: SolidTopBarProps) {
  const navigate = useNavigate();
  return (
    <Box
      w="full"
      p="5"
      position="sticky"
      top="56px"
      zIndex="999"
      bg="white"
      shadow={"xs"}
      {...props}
    >
      <HStack
        justify={"space-between"}
        flexDirection={
          i18n.language === "ar"
            ? { base: "column-reverse", lg: "row-reverse" }
            : {
                base: "column",
                lg: "row",
              }
        }
      >
        <HStack
          gap={3}
          flexDirection={i18n.language === "ar" ? "row-reverse" : "row"}
        >
          <Button aria-label={a11yLabel("back")}
            variant="ghost"
            size="md"
            _hover={{ bg: "gray.100" }}
            onClick={() => navigate(-1)}
          >
            <IoArrowBack />
          </Button>
          <VStack align="start" gap={0}>
            <Text fontSize="2xl" fontWeight="medium">
              {title}
            </Text>
            <Text fontSize="sm" color="fg.muted">
              {description}
            </Text>
          </VStack>
        </HStack>
        {children}
      </HStack>
    </Box>
  );
}
