import {
  Box,
  Button,
  Heading,
  Text,
  VStack,
  HStack,
  Container,
} from "@chakra-ui/react";
import { useTranslation } from "react-i18next";
import { useNavigate } from "react-router";
import { LuArrowLeft } from "react-icons/lu";

export default function NotFound() {
  const { t } = useTranslation();
  const navigate = useNavigate();

  return (
    <Box
      minH="90vh"
      display="flex"
      alignItems="center"
      justifyContent="center"
      px={4}
      // bg="radial-gradient(circle, rgba(255, 255, 255, 1) 0%, rgba(148, 187, 233, 1) 100%)"
    >
      <Container h={"100%"}>
        <VStack gap={8} textAlign="center">
          <Box
            position="relative"
            borderRadius="full"
            animation="floating 4s ease-in-out infinite"
            css={{
              "@keyframes floating": {
                "0%": { transform: "translateY(0px)" },
                "50%": { transform: "translateY(-20px)" },
                "100%": { transform: "translateY(0px)" },
              },
            }}
          >
            <Heading
              fontSize={{ base: "6xl", md: "8xl" }}
              fontWeight="black"
              lineHeight="1"
              bgGradient="to-br"
              gradientFrom="brand.400"
              gradientTo="blue.600"
              bgClip="text"
              filter="drop-shadow(0 10px 10px rgba(20, 184, 166, 0.2))"
            >
              404
            </Heading>
          </Box>

          <VStack gap={4}>
            <Heading
              fontSize={{ base: "2xl", md: "3xl" }}
              fontWeight="bold"
              color="gray.800"
              _dark={{ color: "white" }}
            >
              {t("notfound.title")}
            </Heading>

            <Text
              color="gray.500"
              _dark={{ color: "gray.500" }}
              fontSize={{ base: "md", md: "lg" }}
              maxW="md"
            >
              {t("notfound.description")}
            </Text>
          </VStack>

          <HStack
            gap={4}
            flexDir={{ base: "column", sm: "row" }}
            w={{ base: "full", sm: "auto" }}
          >
            <Button
              size="lg"
              colorPalette="brand"
              variant="solid"
              px={8}
              rounded="full"
              onClick={() => navigate("/")}
              boxShadow="0 4px 14px 0 rgba(20, 184, 166, 0.39)"
              _hover={{
                transform: "translateY(-2px)",
                boxShadow: "0 6px 20px rgba(20, 184, 166, 0.45)",
              }}
              transition="all 0.2s"
            >
              <HStack gap={2}>
                <LuArrowLeft className="rtl-flip" />
                <Text>{t("notfound.go_home")}</Text>
              </HStack>
            </Button>
          </HStack>
        </VStack>
      </Container>
    </Box>
  );
}
