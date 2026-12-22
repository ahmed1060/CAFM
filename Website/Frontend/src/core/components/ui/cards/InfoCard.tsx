import { Box, VStack, HStack, Text, Icon } from "@chakra-ui/react";
import bg_layer from "../../../../assets/BG_Card_layer.webp";
import { formatNumber } from "@/core/utils/main.constants";
import { GoArrowRight } from "react-icons/go";
import { useNavigate } from "react-router";
import { useTranslation } from "react-i18next";
import { keyboardClick } from "@/core/utils/a11y";

interface filters {
  status?: string | number;
  service_class?: string | number;
}
interface InfoCardProps {
  bgColor?: string;
  mainIcon?: React.ReactNode;
  title?: string;
  subtitle?: string;
  value?: number;
  trend?: string;
  bGLayer?: number;
  trendIcon?: React.ReactNode;
  goto?: string;
  filters?: filters;
}


export function InfoCard({
  bgColor,
  mainIcon,
  title,
  subtitle,
  value,
  trend,
  trendIcon,
  bGLayer = 0,
  goto,
  filters,
}: InfoCardProps) {
  const navigate = useNavigate();
  const laterDeg = Math.floor(((value || 0) * bGLayer) / 180) * 180;
  const { i18n } = useTranslation();
  const currentLang = i18n.language === "ar" ? "row" : "row-reverse";

  return (
    <Box
      bg={bgColor}
      borderRadius="2xl"
      p={6}
      color="white"
      position="relative"
      overflow="hidden"
      cursor="pointer"
      transition="all 0.1s ease-out"
      _after={{
        content: '""',
        bgImage: `url(${bg_layer})`,
        bgSize: "cover",
        bgRepeat: "repeat",
        position: "absolute",
        top: 0,
        left: 0,
        right: 0,
        bottom: 0,
        opacity: 0.2,
        transform: `rotate(${laterDeg}deg)`,
      }}
      _hover={{
        scale: "1.05",
        boxShadow: "0 0 10px rgba(0,0,0,0.2)",
        "& .hover-arrow": { opacity: 1, transform: "translateX(0)" },
      }}
      {...keyboardClick} onClick={() => {
        if (goto) {
          navigate(goto, { state: { filters } });
        }
      }}
    >
      <VStack align="start" gap={1} position="relative" zIndex={4}>
        {mainIcon && (
          <HStack
            justifyContent="space-between"
            w="full"
            flexDirection={currentLang}
          >
            <Box mb={"5px"} bg="blackAlpha.200" p={3} borderRadius="2xl">
              <Icon size="lg">{mainIcon}</Icon>
            </Box>
            <Icon
              className="hover-arrow"
              size="lg"
              as={GoArrowRight}
              opacity={0}
              transform="translateX(-6px)"
              transition="all 0.2s ease"
            />
          </HStack>
        )}

        <Text fontSize="3xl" fontWeight="bold" lineHeight="1">
          {formatNumber(value)}
        </Text>

        <Text fontSize="xs" fontWeight="semibold">
          {title}
        </Text>

        <Text fontSize="10px" opacity="0.9" mb={1}>
          {subtitle}
        </Text>
        {trendIcon && (
          <HStack gap={1} fontSize="sm" align="start">
            <Icon size="sm">{trendIcon}</Icon>
            <Text fontWeight="medium" fontSize={"xs"}>
              {trend}
            </Text>
          </HStack>
        )}
      </VStack>
    </Box>
  );
}
